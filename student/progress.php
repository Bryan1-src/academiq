<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('student');
$db=getDB();$pageTitle='Progress Chart';$activePage='progress';
$studentId=(int)($_SESSION['student_id']??0);
include __DIR__.'/../includes/header.php';
$allTerms=getAllTerms($db);
$subjects=$db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();

// Overall avg per term
$overallData=[];
foreach($allTerms as $t){
    $v=$db->prepare("SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE student_id=? AND term_id=?");
    $v->execute([$studentId,$t['id']]);
    $overallData[]=$v->fetchColumn();
}

// Per-subject per-term
$subjectDatasets=[];
$colors=['#4f8ef7','#7c5cfc','#2dd4a0','#f5a623','#f25c5c','#a855f7','#ec4899'];
foreach($subjects as $i=>$sub){
    $vals=[];$hasData=false;
    foreach($allTerms as $t){
        $v=$db->prepare("SELECT ROUND((test_score+assignment+exam_score)/120*100,1) FROM marks WHERE student_id=? AND subject_id=? AND term_id=?");
        $v->execute([$studentId,$sub['id'],$t['id']]);
        $val=$v->fetchColumn();
        $vals[]=$val!==false?(float)$val:null;
        if($val!==false)$hasData=true;
    }
    if($hasData) $subjectDatasets[]=['label'=>$sub['name'],'data'=>$vals,'borderColor'=>$colors[$i%count($colors)],'backgroundColor'=>'transparent','tension'=>0.4,'pointRadius'=>4,'spanGaps'=>true];
}

// Progress summary table
$progressSummary=[];
foreach($subjects as $sub){
    $row=['name'=>$sub['name'],'terms'=>[]];
    $hasData=false;
    foreach($allTerms as $t){
        $v=$db->prepare("SELECT ROUND((test_score+assignment+exam_score)/120*100,1) FROM marks WHERE student_id=? AND subject_id=? AND term_id=?");
        $v->execute([$studentId,$sub['id'],$t['id']]);
        $val=$v->fetchColumn();
        $row['terms'][]=$val!==false?(float)$val:null;
        if($val!==false)$hasData=true;
    }
    if($hasData) $progressSummary[]=$row;
}
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Overall Average Across Terms</h3></div>
  <div class="chart-container" style="height:260px"><canvas id="overallChart"></canvas></div>
</div>
<?php if($subjectDatasets): ?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Subject Progress Per Term</h3></div>
  <div class="chart-container" style="height:280px"><canvas id="subjectChart"></canvas></div>
</div>
<?php endif; ?>
<?php if($progressSummary): ?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Progress Summary</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Subject</th>
        <?php foreach($allTerms as $t): ?><th class="center">Term <?=$t['term_number']?></th><?php endforeach; ?>
        <th class="center">Trend</th>
      </tr></thead>
      <tbody>
        <?php foreach($progressSummary as $row):
          $valid=array_filter($row['terms'],fn($x)=>$x!==null);
          $last=end($valid);$prev=prev($valid);
          $trend=$prev!==false&&$last!==false?($last>$prev?'↑ Up':($last<$prev?'↓ Down':'→ Same')):'—';
          $tc=$trend==='↑ Up'?'var(--green)':($trend==='↓ Down'?'var(--red)':'var(--text2)');
        ?>
        <tr>
          <td><strong><?=clean($row['name'])?></strong></td>
          <?php foreach($row['terms'] as $v): ?>
          <td class="center" style="<?=$v!==null?'background:'.($v>=80?'rgba(45,212,160,.12)':($v>=70?'rgba(79,142,247,.1)':($v>=60?'rgba(245,166,35,.1)':'rgba(242,92,92,.1)'))).'!important;color:'.($v>=80?'var(--green)':($v>=70?'var(--accent)':($v>=60?'var(--amber)':'var(--red)'))).'!important;font-weight:600':''?>">
            <?=$v!==null?$v.'%':'–'?>
          </td>
          <?php endforeach; ?>
          <td class="center" style="color:<?=$tc?>;font-weight:600"><?=$trend?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>
new Chart(document.getElementById('overallChart'),{type:'line',data:{
  labels:<?=json_encode(array_map(fn($t)=>'Term '.$t['term_number'].' '.$t['academic_year'],$allTerms))?>,
  datasets:[{label:'Overall Average %',data:<?=json_encode($overallData)?>,
    borderColor:'#4f8ef7',backgroundColor:'rgba(79,142,247,.1)',fill:true,tension:0.4,pointRadius:6,spanGaps:true}]
},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},
  scales:{y:{beginAtZero:true,max:100,grid:{color:'rgba(255,255,255,.05)'}},x:{grid:{display:false}}}}});

<?php if($subjectDatasets): ?>
new Chart(document.getElementById('subjectChart'),{type:'line',data:{
  labels:<?=json_encode(array_map(fn($t)=>'Term '.$t['term_number'],$allTerms))?>,
  datasets:<?=json_encode($subjectDatasets)?>
},options:{responsive:true,maintainAspectRatio:false,
  plugins:{legend:{labels:{color:'#8b90a7',font:{size:11}}}},
  scales:{y:{beginAtZero:true,max:100,grid:{color:'rgba(255,255,255,.05)'}},x:{grid:{display:false}}}}});
<?php endif; ?>
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
