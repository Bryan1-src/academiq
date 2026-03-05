<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('student');
$db=getDB();$pageTitle='Dashboard';$activePage='dashboard';
$studentId=(int)($_SESSION['student_id']??0);
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);

$me=$db->prepare("SELECT s.*,u.full_name,u.email,c.name AS class_name FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id WHERE s.id=?");
$me->execute([$studentId]);$me=$me->fetch();
if(!$me){redirect('/logout.php');}

$marks=getStudentTermMarks($db,$studentId,$termId);
$att=getStudentAttendance($db,$studentId,$termId);
$remarks=getStudentRemarks($db,$studentId,$termId);
$avg=count($marks)?round(array_sum(array_column($marks,'percentage'))/count($marks),1):null;
$grade=$avg!==null?computeGrade((float)$avg):null;
$attPct=$att?round($att['days_present']/$att['total_days']*100,1):null;

// Radar chart data
$radarLabels=array_column($marks,'subject_name');
$radarData=array_column($marks,'percentage');
?>
<div class="student-info-card">
  <div class="student-avatar-lg"><?=mb_substr($me['full_name'],0,1)?></div>
  <div>
    <h2><?=clean($me['full_name'])?></h2>
    <div class="student-meta">
      <span><?=clean($me['class_name'])?></span>
      <span><?=clean($me['combination'])?></span>
      <span><?=clean($me['reg_number'])?></span>
      <span>Year <?=$me['academic_year']?></span>
    </div>
  </div>
</div>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Average Score</div><div class="stat-value" style="color:<?=$avg>=70?'var(--green)':($avg>=50?'var(--amber)':'var(--red)')?>"><?=$avg??'–'?>%</div><div class="stat-sub">Term <?=$activeTerm['term_number']?></div><div class="stat-icon"><i class="fas fa-chart-line"></i></div></div>
  <div class="stat-card"><div class="stat-label">Overall Grade</div><div class="stat-value" style="color:<?=$grade?gradeColor($grade):'var(--text2)'?>"><?=$grade??'–'?></div><div class="stat-sub"><?=$avg>=80?'Excellent':($avg>=70?'Very Good':($avg>=60?'Good':($avg>=50?'Pass':'Needs Improvement')))?></div><div class="stat-icon"><i class="fas fa-trophy"></i></div></div>
  <div class="stat-card"><div class="stat-label">Attendance</div><div class="stat-value" style="color:<?=$attPct>=80?'var(--green)':'var(--amber)'?>"><?=$attPct??'–'?>%</div><div class="stat-sub"><?=$att?$att['days_present'].'/'.$att['total_days'].' days':'No data'?></div><div class="stat-icon"><i class="fas fa-clipboard-list"></i></div></div>
  <div class="stat-card"><div class="stat-label">Remarks</div><div class="stat-value" style="color:var(--accent2)"><?=count($remarks)?></div><div class="stat-sub">Teacher comments</div><div class="stat-icon"><i class="fas fa-comment-dots"></i></div></div>
</div>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Subject Performance</h3><a href="/student/marks.php" class="card-action">Details →</a></div>
    <?php if($radarLabels): ?>
    <div class="chart-container" style="height:230px"><canvas id="radarChart"></canvas></div>
    <?php else: ?><div class="empty-state"><span class="empty-icon"><i class="fas fa-chart-line"></i></span><h3>No marks yet</h3></div><?php endif; ?>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Latest Remarks</h3><a href="/student/remarks.php" class="card-action">All →</a></div>
    <?php if($remarks): ?>
    <?php foreach(array_slice($remarks,0,3) as $r): ?>
    <div class="remark-item"><div class="remark-header"><span class="remark-subject"><?=clean($r['subject_name'])?></span><span class="remark-meta"><?=clean($r['teacher_name'])?></span></div><div class="remark-text"><?=clean($r['comment'])?></div></div>
    <?php endforeach; ?>
    <?php else: ?><div class="empty-state"><span class="empty-icon"><i class="fas fa-comment-dots"></i></span><h3>No remarks yet</h3></div><?php endif; ?>
  </div>
</div>
<?php if($radarLabels): ?>
<script>
new Chart(document.getElementById('radarChart'),{type:'radar',data:{
  labels:<?=json_encode($radarLabels)?>,
  datasets:[{label:'Score %',data:<?=json_encode(array_map('floatval',$radarData))?>,fill:true,
    backgroundColor:'rgba(79,142,247,.15)',borderColor:'var(--accent)',pointBackgroundColor:'var(--accent)',pointRadius:4}]
},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},
  scales:{r:{beginAtZero:true,max:100,grid:{color:'rgba(255,255,255,.08)'},
    ticks:{color:'#8b90a7',stepSize:20},pointLabels:{color:'#8b90a7',font:{size:10}}}}}});
</script>
<?php endif; ?>
<?php include __DIR__.'/../includes/footer.php'; ?>
