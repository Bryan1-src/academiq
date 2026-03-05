<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('student');
$db=getDB();$pageTitle='Teacher Remarks';$activePage='remarks';
$studentId=(int)($_SESSION['student_id']??0);
include __DIR__.'/../includes/header.php';
$allTerms=getAllTerms($db);
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">All Teacher Remarks</h3></div>
  <?php
  $hasAny=false;
  foreach($allTerms as $t):
    $remarks=getStudentRemarks($db,$studentId,$t['id']);
    if(empty($remarks)) continue;
    $hasAny=true;
  ?>
  <div style="margin-bottom:20px">
    <h4 style="font-size:.9rem;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.06em;margin-bottom:12px">Term <?=$t['term_number']?> – <?=$t['academic_year']?></h4>
    <?php foreach($remarks as $r): ?>
    <div class="remark-item">
      <div class="remark-header">
        <span class="remark-subject"><?=clean($r['subject_name'])?></span>
        <span class="remark-meta"><?=clean($r['teacher_name'])?> · <?=date('M j, Y',strtotime($r['created_at']))?></span>
      </div>
      <div class="remark-text"><?=clean($r['comment'])?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <?php if(!$hasAny): ?>
  <div class="empty-state"><span class="empty-icon"><i class="fas fa-comment-dots"></i></span><h3>No remarks yet</h3><p>Your teachers haven't added any remarks yet.</p></div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
