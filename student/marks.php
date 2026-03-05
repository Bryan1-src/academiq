<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('student');
$db=getDB();$pageTitle='My Marks';$activePage='marks';
$studentId=(int)($_SESSION['student_id']??0);
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);

$marks=getStudentTermMarks($db,$studentId,$termId);
$avg=count($marks)?round(array_sum(array_column($marks,'percentage'))/count($marks),1):null;
?>
<?php if($marks): ?>
<div class="grid-3" style="margin-bottom:20px">
  <?php foreach($marks as $m): $g=computeGrade((float)$m['percentage']); ?>
  <div class="subject-card">
    <div class="subject-name"><?=clean($m['subject_name'])?> <span class="badge badge-purple" style="font-size:.65rem"><?=clean($m['subject_code'])?></span></div>
    <div class="mark-row">
      <div class="mark-pill">Test: <strong><?=$m['test_score']?>/20</strong></div>
      <div class="mark-pill">Assign: <strong><?=$m['assignment']?>/20</strong></div>
      <div class="mark-pill">Exam: <strong><?=$m['exam_score']?>/80</strong></div>
    </div>
    <div class="progress-wrap" style="margin-bottom:8px">
      <div class="progress-bar" style="width:<?=$m['percentage']?>%;background:<?=$m['percentage']>=80?'var(--green)':($m['percentage']>=70?'var(--accent)':($m['percentage']>=60?'var(--amber)':'var(--red)'))?>"></div>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between">
      <span style="font-size:1.1rem;font-weight:800"><?=$m['percentage']?>%</span>
      <?=gradeBadge($g)?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Marks Summary – Term <?=$activeTerm['term_number']?></h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Subject</th><th class="center">Test/20</th><th class="center">Assign/20</th><th class="center">Exam/80</th><th class="center">Total/120</th><th class="center">%</th><th class="center">Grade</th></tr></thead>
      <tbody>
        <?php foreach($marks as $m): $g=computeGrade((float)$m['percentage']); ?>
        <tr><td><strong><?=clean($m['subject_name'])?></strong></td><td class="center"><?=$m['test_score']?></td><td class="center"><?=$m['assignment']?></td><td class="center"><?=$m['exam_score']?></td><td class="center fw-bold"><?=$m['total']?></td><td class="center"><?=$m['percentage']?>%</td><td class="center"><?=gradeBadge($g)?></td></tr>
        <?php endforeach; ?>
        <?php if($avg!==null): $og=computeGrade((float)$avg); ?>
        <tr style="background:var(--surface2)"><td colspan="5" style="text-align:right;font-weight:600;font-size:.85rem;color:var(--text2)">Overall Average →</td><td class="center fw-bold"><?=$avg?>%</td><td class="center"><?=gradeBadge($og)?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
<div class="empty-state"><span class="empty-icon"><i class="fas fa-pen-to-square"></i></span><h3>No marks recorded</h3><p>No marks have been entered for Term <?=$activeTerm['term_number']?> yet.</p></div>
<?php endif; ?>
<?php include __DIR__.'/../includes/footer.php'; ?>
