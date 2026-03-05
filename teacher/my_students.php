<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('teacher');
$db=getDB();$pageTitle='My Students';$activePage='my-students';
$teacherId=(int)($_SESSION['teacher_id']??0);
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);

// Get subjects assigned to this teacher
$subQ=$db->prepare("SELECT id FROM subjects WHERE teacher_id=?");$subQ->execute([$teacherId]);
$subIds=array_column($subQ->fetchAll(),'id');

// Get students only from classes where this teacher's subjects are offered
$students=[];
if($subIds){
    // Get classes that have this teacher's subjects assigned
    $classStmt=$db->prepare("SELECT DISTINCT class_id FROM class_subjects WHERE subject_id IN (".implode(',',array_fill(0,count($subIds),'?')).")");
    $classStmt->execute($subIds);
    $classIds=array_column($classStmt->fetchAll(),'class_id');
    
    if($classIds){
        $inClause=implode(',',array_fill(0,count($classIds),'?'));
        $students=$db->prepare("SELECT s.id,u.full_name,c.name AS class_name,s.reg_number,s.combination FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id WHERE s.class_id IN ($inClause) ORDER BY c.name,u.full_name");
        $students->execute($classIds);
        $students=$students->fetchAll();
    }
}
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">My Students – Term <?=$activeTerm['term_number']??''?></h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Reg No.</th><th>Name</th><th>Class</th><th class="center">Marks Entered</th><th class="center">Avg Score</th><th class="center">Grade</th><th>Attendance</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($students as $s):
          $marksCount=0;$avg=null;
          if($subIds){
              $in=implode(',',array_fill(0,count($subIds),'?'));
              $mc=$db->prepare("SELECT COUNT(*),ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE student_id=? AND subject_id IN($in) AND term_id=?");
              $mc->execute([$s['id'],...$subIds,$termId]);
              [$marksCount,$avg]=$mc->fetch(PDO::FETCH_NUM);
          }
          $att=getStudentAttendance($db,$s['id'],$termId);
          $attPct=$att?round($att['days_present']/$att['total_days']*100,1):null;
          $grade=$avg!==null?computeGrade((float)$avg):null;
        ?>
        <tr>
          <td class="text-muted" style="font-size:.8rem"><?=clean($s['reg_number'])?></td>
          <td><strong><?=clean($s['full_name'])?></strong></td>
          <td><span class="badge badge-blue"><?=clean($s['class_name'])?></span></td>
          <td class="center"><?=$marksCount?></td>
          <td class="center fw-bold"><?=$avg!==null?$avg.'%':'–'?></td>
          <td class="center"><?=$grade?gradeBadge($grade):'–'?></td>
          <td><?=$attPct!==null?attendanceBadge($attPct):'<span class="text-muted">–</span>'?></td>
          <td><a href="/admin/student_report.php?id=<?=$s['id']?>&term_id=<?=$termId?>" class="btn btn-ghost btn-sm">Report</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($students)): ?>
        <tr><td colspan="8"><div class="empty-state"><span class="empty-icon"><i class="fas fa-user-graduate"></i></span><h3>No students found</h3><p>You don't have any students assigned yet.</p></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

