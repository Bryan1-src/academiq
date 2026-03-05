<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('teacher');
$db=getDB();$pageTitle='Attendance';$activePage='attendance';$msg='';
$teacherId=(int)($_SESSION['teacher_id']??0);

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfVerify();
    $sid=(int)$_POST['student_id'];$tid=(int)$_POST['term_id'];
    $present=min((int)$_POST['days_present'],(int)$_POST['total_days']);
    $total=max(1,(int)$_POST['total_days']);
    $db->prepare("INSERT INTO attendance(student_id,term_id,days_present,total_days)VALUES(?,?,?,?)
        ON DUPLICATE KEY UPDATE days_present=?,total_days=?,updated_at=NOW()")
       ->execute([$sid,$tid,$present,$total,$present,$total]);
    $msg=alertHtml('success','Attendance saved.');
}
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);
$terms=getAllTerms($db);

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
        $students=$db->prepare("SELECT s.id,u.full_name,c.name AS class_name FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id WHERE s.class_id IN ($inClause) ORDER BY c.name,u.full_name");
        $students->execute($classIds);
        $students=$students->fetchAll();
    }
}
?>
<?=$msg?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Update Attendance</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Student</th><th>Class</th><th>Term</th><th>Days Present</th><th>Total Days</th><th>Current %</th><th></th></tr></thead>
      <tbody>
        <?php foreach($students as $s):
          $att=getStudentAttendance($db,$s['id'],$termId);
        ?>
        <tr>
          <td><strong><?=clean($s['full_name'])?></strong></td>
          <td><?=clean($s['class_name'])?></td>
          <td colspan="5">
            <form method="POST" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
              <input type="hidden" name="student_id" value="<?=$s['id']?>">
              <select class="select-field" name="term_id" style="width:130px;padding:6px 8px;font-size:.82rem">
                <?php foreach($terms as $t): ?><option value="<?=$t['id']?>" <?=$t['id']==$termId?'selected':''?>>Term <?=$t['term_number']?></option><?php endforeach; ?>
              </select>
              <input class="input-field" type="number" name="days_present" value="<?=$att?$att['days_present']:0?>" min="0" max="300" style="width:80px;padding:6px 10px">
              <span class="text-muted">/</span>
              <input class="input-field" type="number" name="total_days" value="<?=$att?$att['total_days']:48?>" min="1" max="300" style="width:80px;padding:6px 10px">
              <?php if($att): ?><span class="text-muted" style="font-size:.82rem"><?=$att['percentage']?>%</span><?php endif; ?>
              <button class="btn btn-accent btn-sm">Save</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($students)): ?>
        <tr><td colspan="7"><div class="empty-state"><span class="empty-icon"><i class="fas fa-user-graduate"></i></span><h3>No students found</h3><p>You don't have any students assigned yet.</p></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

