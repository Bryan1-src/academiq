<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('student');
$db=getDB();$pageTitle='My Attendance';$activePage='attendance';
$studentId=(int)($_SESSION['student_id']??0);
include __DIR__.'/../includes/header.php';
$allTerms=getAllTerms($db);
$attData=[];
foreach($allTerms as $t){
    $a=getStudentAttendance($db,$studentId,$t['id']);
    $attData[]=['term'=>$t,'att'=>$a,'pct'=>$a?round($a['days_present']/$a['total_days']*100,1):null];
}
$termId=(int)($activeTerm['id']??1);
$curAtt=getStudentAttendance($db,$studentId,$termId);
?>
<div class="stats-grid">
  <?php foreach($attData as $d): ?>
  <div class="stat-card">
    <div class="stat-label">Term <?=$d['term']['term_number']?> – <?=$d['term']['academic_year']?></div>
    <div class="stat-value" style="color:<?=$d['pct']>=80?'var(--green)':($d['pct']>=60?'var(--amber)':'var(--red)');?>"><?=$d['pct']??'–'?>%</div>
    <div class="stat-sub"><?=$d['att']?$d['att']['days_present'].'/'.$d['att']['total_days'].' days':'No data'?></div>
    <?php if($d['att']): ?>
    <div class="progress-wrap" style="margin-top:10px"><div class="progress-bar" style="width:<?=$d['pct']?>%;background:<?=$d['pct']>=80?'var(--green)':($d['pct']>=60?'var(--amber)':'var(--red)')?>"></div></div>
    <?php endif; ?>
    <div class="stat-icon"><?php if($d['pct']>=80): ?><i class="fas fa-check-circle"></i><?php elseif($d['pct']>=60): ?><i class="fas fa-exclamation-triangle"></i><?php else: ?><i class="fas fa-times-circle"></i><?php endif; ?></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Attendance Trend Across Terms</h3></div>
  <div class="chart-container" style="height:240px"><canvas id="attChart"></canvas></div>
</div>

<?php if($curAtt): ?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Term <?=$activeTerm['term_number']?> – Day-by-Day View</h3></div>
  <div style="display:flex;flex-wrap:wrap;gap:6px">
    <?php for($i=1;$i<=$curAtt['total_days'];$i++): $present=$i<=$curAtt['days_present']; ?>
    <div style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:600;border:1px solid <?=$present?'var(--green)':'var(--red)';?>;background:<?=$present?'rgba(45,212,160,.15)':'rgba(242,92,92,.15)'?>;color:<?=$present?'var(--green)':'var(--red)'?>" title="Day <?=$i?>: <?=$present?'Present':'Absent'?>"><?=$i?></div>
    <?php endfor; ?>
  </div>
  <div style="margin-top:12px;display:flex;gap:20px;font-size:.82rem">
    <span style="color:var(--green)">● Present: <?=$curAtt['days_present']?></span>
    <span style="color:var(--red)">● Absent: <?=$curAtt['total_days']-$curAtt['days_present']?></span>
  </div>
</div>
<?php endif; ?>

<script>
new Chart(document.getElementById('attChart'),{type:'bar',data:{
  labels:<?=json_encode(array_map(fn($d)=>'Term '.$d['term']['term_number'],$attData))?>,
  datasets:[
    {label:'Present',data:<?=json_encode(array_map(fn($d)=>$d['att']?$d['att']['days_present']:0,$attData))?>,backgroundColor:'rgba(45,212,160,.7)',borderRadius:4},
    {label:'Absent', data:<?=json_encode(array_map(fn($d)=>$d['att']?$d['att']['total_days']-$d['att']['days_present']:0,$attData))?>,backgroundColor:'rgba(242,92,92,.5)',borderRadius:4}
  ]
},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{labels:{color:'#8b90a7'}}},
  scales:{y:{beginAtZero:true,grid:{color:'rgba(255,255,255,.05)'}},x:{grid:{display:false}}}}});
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
