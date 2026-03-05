<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('teacher');
$db=getDB();$pageTitle='Enter Marks';$activePage='enter-marks';$msg='';
$teacherId=(int)($_SESSION['teacher_id']??0);

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfVerify();
    $action=$_POST['action']??'';

    if($action==='save'){
        $sid=(int)$_POST['student_id'];$subid=(int)$_POST['subject_id'];
        $termId2=(int)$_POST['term_id'];
        $test=min(20,max(0,(float)$_POST['test_score']));
        $assign=min(20,max(0,(float)$_POST['assignment']));
        $exam=min(80,max(0,(float)$_POST['exam_score']));

        // Verify teacher owns subject
        $owns=$db->prepare("SELECT id FROM subjects WHERE id=? AND teacher_id=?");
        $owns->execute([$subid,$teacherId]);
        if(!$owns->fetch()){$msg=alertHtml('error','You are not assigned to this subject.');goto render;}

        try{
            $db->prepare("INSERT INTO marks(student_id,subject_id,term_id,test_score,assignment,exam_score)
                          VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE test_score=?,assignment=?,exam_score=?,updated_at=NOW()")
               ->execute([$sid,$subid,$termId2,$test,$assign,$exam,$test,$assign,$exam]);
            $msg=alertHtml('success','Marks saved successfully.');
        }catch(PDOException $e){$msg=alertHtml('error',$e->getMessage());}
    }

    if($action==='delete'){
        $db->prepare("DELETE FROM marks WHERE id=? AND subject_id IN (SELECT id FROM subjects WHERE teacher_id=?)")
           ->execute([(int)$_POST['mark_id'],$teacherId]);
        $msg=alertHtml('success','Mark deleted.');
    }
}
render:
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);

$mySubs=$db->prepare("SELECT * FROM subjects WHERE teacher_id=? ORDER BY name");$mySubs->execute([$teacherId]);$mySubs=$mySubs->fetchAll();

// Get subject IDs that this teacher teaches
$subIds=array_column($mySubs,'id');

// Get classes that have these subjects assigned
$classIds=[];
if($subIds){
    $classStmt=$db->prepare("SELECT DISTINCT class_id FROM class_subjects WHERE subject_id IN (".implode(',',array_fill(0,count($subIds),'?')).")");
    $classStmt->execute($subIds);
    $classIds=array_column($classStmt->fetchAll(),'class_id');
}

// Get students only from classes where this teacher's subject is offered
if($classIds){
    $inClause=implode(',',array_fill(0,count($classIds),'?'));
    $students=$db->prepare("SELECT s.id,u.full_name,c.name AS class_name FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id WHERE s.class_id IN ($inClause) ORDER BY c.name,u.full_name");
    $students->execute($classIds);
    $students=$students->fetchAll();
}else{
    $students=[];
}
$terms=getAllTerms($db);

// Marks already recorded (this term, my subjects, only for classes where subject is offered)
$subIds=array_column($mySubs,'id');
$existing=[];
if($subIds && $classIds){
    $inSub=implode(',',array_fill(0,count($subIds),'?'));
    $inClass=implode(',',array_fill(0,count($classIds),'?'));
    $ex=$db->prepare("SELECT vm.*,u.full_name AS student_name,s2.name AS subject_name,s2.code
        FROM v_marks vm JOIN marks m ON m.id=vm.id JOIN students st ON st.id=vm.student_id
        JOIN users u ON u.id=st.user_id JOIN subjects s2 ON s2.id=vm.subject_id
        WHERE vm.subject_id IN($inSub) AND vm.term_id=? AND st.class_id IN($inClass) ORDER BY u.full_name,s2.name");
    $ex->execute([...$subIds,$termId,...$classIds]);
    $existing=$ex->fetchAll();
}
?>
<?=$msg?>
<div class="grid-2" style="margin-bottom:0">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Record Marks</h3></div>
    <?php if(empty($mySubs)): ?>
    <div class="alert alert-info">No subjects assigned to you. Contact admin.</div>
    <?php else: ?>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
      <input type="hidden" name="action" value="save">
      <div class="form-group"><label class="field-label">Student *</label>
        <select class="select-field" name="student_id" required>
          <option value="">– Select Student –</option>
          <?php foreach($students as $s): ?><option value="<?=$s['id']?>"><?=clean($s['full_name'])?> – <?=clean($s['class_name'])?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="field-label">Subject *</label>
        <select class="select-field" name="subject_id" required>
          <option value="">– Select Subject –</option>
          <?php foreach($mySubs as $s): ?><option value="<?=$s['id']?>"><?=clean($s['name'])?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="field-label">Term *</label>
        <select class="select-field" name="term_id">
          <?php foreach($terms as $t): ?><option value="<?=$t['id']?>" <?=$t['id']==$termId?'selected':''?>>Term <?=$t['term_number']?> – <?=$t['academic_year']?></option><?php endforeach; ?>
        </select>
      </div>
      <hr class="divider">
      <div class="form-row-3">
        <div class="form-group">
          <label class="field-label">Test Score</label>
          <input class="input-field" type="number" name="test_score" min="0" max="20" step="0.5" placeholder="0–20">
          <span class="text-muted" style="font-size:.75rem">out of 20</span>
        </div>
        <div class="form-group">
          <label class="field-label">Assignment</label>
          <input class="input-field" type="number" name="assignment" min="0" max="20" step="0.5" placeholder="0–20">
          <span class="text-muted" style="font-size:.75rem">out of 20</span>
        </div>
        <div class="form-group">
          <label class="field-label">Exam Score</label>
          <input class="input-field" type="number" name="exam_score" min="0" max="80" step="0.5" placeholder="0–80">
          <span class="text-muted" style="font-size:.75rem">out of 80</span>
        </div>
      </div>
      <button type="submit" class="btn btn-accent" style="width:100%"><i class="fas fa-save"></i> Save Marks</button>
    </form>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Grade Reference</h3></div>
    <table>
      <thead><tr><th>Grade</th><th>Percentage</th><th>Description</th></tr></thead>
      <tbody>
        <tr><td><?=gradeBadge('A')?></td><td>80% – 100%</td><td>Excellent</td></tr>
        <tr><td><?=gradeBadge('B')?></td><td>70% – 79%</td><td>Very Good</td></tr>
        <tr><td><?=gradeBadge('C')?></td><td>60% – 69%</td><td>Good</td></tr>
        <tr><td><?=gradeBadge('D')?></td><td>50% – 59%</td><td>Pass</td></tr>
        <tr><td><?=gradeBadge('F')?></td><td>Below 50%</td><td>Fail</td></tr>
      </tbody>
    </table>
    <hr class="divider">
    <div class="text-muted" style="font-size:.82rem">
      <strong style="color:var(--text)">Scoring:</strong><br>
      Test: 20 pts · Assignment: 20 pts · Exam: 80 pts<br>
      Total: 120 pts | Grade = (Total/120)×100%
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">My Marks – Term <?=$activeTerm['term_number']??''?> (<?=count($existing)?> records)</h3>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Student</th><th>Subject</th><th class="center">Test</th><th class="center">Assign</th><th class="center">Exam</th><th class="center">%</th><th class="center">Grade</th><th></th></tr></thead>
      <tbody>
        <?php foreach($existing as $m): ?>
        <tr>
          <td><?=clean($m['student_name'])?></td>
          <td><span class="badge badge-purple"><?=clean($m['code'])?></span> <?=clean($m['subject_name'])?></td>
          <td class="center"><?=$m['test_score']?></td>
          <td class="center"><?=$m['assignment']?></td>
          <td class="center"><?=$m['exam_score']?></td>
          <td class="center fw-bold"><?=$m['percentage']?>%</td>
          <td class="center"><?=gradeBadge($m['grade'])?></td>
          <td>
            <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
              <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="mark_id" value="<?=$m['id']?>">
              <button class="btn btn-danger btn-sm"><i class="fas fa-times"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($existing)): ?>
        <tr><td colspan="8"><div class="empty-state"><span class="empty-icon"><i class="fas fa-pen-to-square"></i></span><h3>No marks yet</h3></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
