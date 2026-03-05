<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('teacher');
$db=getDB();$pageTitle='Remarks';$activePage='remarks';$msg='';
$teacherId=(int)($_SESSION['teacher_id']??0);

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfVerify();
    if(($_POST['action']??'')==='add'){
        $sid=(int)$_POST['student_id'];$subid=(int)$_POST['subject_id'];
        $tid=(int)$_POST['term_id'];$comment=trim($_POST['comment']??'');
        if($sid&&$subid&&$tid&&$comment){
            $db->prepare("INSERT INTO remarks(student_id,teacher_id,subject_id,term_id,comment)VALUES(?,?,?,?,?)")
               ->execute([$sid,$teacherId,$subid,$tid,$comment]);
            $msg=alertHtml('success','Remark added.');
        }else{$msg=alertHtml('error','All fields required.');}
    }
    if(($_POST['action']??'')==='delete'){
        $db->prepare("DELETE FROM remarks WHERE id=? AND teacher_id=?")->execute([(int)$_POST['remark_id'],$teacherId]);
        $msg=alertHtml('success','Remark deleted.');
    }
}
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);
$terms=getAllTerms($db);

// Get subjects assigned to this teacher
$mySubs=$db->prepare("SELECT * FROM subjects WHERE teacher_id=? ORDER BY name");$mySubs->execute([$teacherId]);$mySubs=$mySubs->fetchAll();
$subIds=array_column($mySubs,'id');

// Get students only from classes where this teacher's subjects are offered
$students=[];
if($subIds){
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

$myRemarks=$db->prepare("SELECT r.*,u.full_name AS student_name,s.name AS subject_name,t.term_number
    FROM remarks r JOIN students st ON st.id=r.student_id JOIN users u ON u.id=st.user_id
    JOIN subjects s ON s.id=r.subject_id JOIN terms t ON t.id=r.term_id
    WHERE r.teacher_id=? ORDER BY r.created_at DESC LIMIT 30");
$myRemarks->execute([$teacherId]);$myRemarks=$myRemarks->fetchAll();
?>
<?=$msg?>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Add Remark</h3></div>
    <?php if(empty($mySubs)): ?>
    <div class="alert alert-info">No subjects assigned to you. Contact admin.</div>
    <?php elseif(empty($students)): ?>
    <div class="alert alert-info">No students in your classes yet.</div>
    <?php else: ?>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label class="field-label">Student *</label>
        <select class="select-field" name="student_id" required>
          <option value="">– Select –</option>
          <?php foreach($students as $s): ?><option value="<?=$s['id']?>"><?=clean($s['full_name'])?> (<?=clean($s['class_name'])?>)</option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="field-label">Subject *</label>
        <select class="select-field" name="subject_id" required>
          <option value="">– Select –</option>
          <?php foreach($mySubs as $s): ?><option value="<?=$s['id']?>"><?=clean($s['name'])?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="field-label">Term *</label>
        <select class="select-field" name="term_id">
          <?php foreach($terms as $t): ?><option value="<?=$t['id']?>" <?=$t['id']==$termId?'selected':''?>>Term <?=$t['term_number']?> – <?=$t['academic_year']?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="field-label">Comment *</label>
        <textarea class="textarea-field" name="comment" rows="4" placeholder="Performance feedback, recommendations…"></textarea>
      </div>
      <button type="submit" class="btn btn-accent" style="width:100%">Add Remark</button>
    </form>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">My Recent Remarks</h3></div>
    <div style="max-height:480px;overflow-y:auto">
      <?php if($myRemarks): ?>
      <?php foreach($myRemarks as $r): ?>
      <div class="remark-item">
        <div class="remark-header">
          <span class="remark-subject"><?=clean($r['student_name'])?> – <?=clean($r['subject_name'])?></span>
          <span class="remark-meta">Term <?=$r['term_number']?></span>
        </div>
        <div class="remark-text"><?=clean($r['comment'])?></div>
        <form method="POST" style="margin-top:8px">
          <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="remark_id" value="<?=$r['id']?>">
          <button class="btn btn-danger btn-sm" style="font-size:.75rem;padding:3px 10px" onclick="return confirmDelete('Delete this remark?')">Delete</button>
        </form>
      </div>
      <?php endforeach; ?>
      <?php else: ?>
      <div class="empty-state"><span class="empty-icon"><i class="fas fa-comment-dots"></i></span><h3>No remarks yet</h3></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

