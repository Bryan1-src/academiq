<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$db  = getDB();
$sid = (int)($_GET['id'] ?? 0);

$student = $db->prepare("
    SELECT s.*, u.full_name, u.email, c.name AS class_name
    FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id
    WHERE s.id = ?
");
$student->execute([$sid]);
$student = $student->fetch();

if (!$student) { redirect('/admin/students.php'); }

$pageTitle  = 'Student Report';
$activePage = 'students';
include __DIR__ . '/../includes/header.php';

$termId = (int)($activeTerm['id'] ?? 1);
$marks   = getStudentTermMarks($db, $sid, $termId);
$att     = getStudentAttendance($db, $sid, $termId);
$remarks = getStudentRemarks($db, $sid, $termId);
$allTerms = getAllTerms($db);

// All-terms data for chart
$termData = [];
foreach ($allTerms as $t) {
    $m = $db->prepare("SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE student_id=? AND term_id=?");
    $m->execute([$sid, $t['id']]);
    $termData[] = $m->fetchColumn();
}
?>

<div style="margin-bottom:16px">
  <a href="/admin/students.php" class="btn btn-ghost btn-sm">← Back to Students</a>
</div>

<div class="student-info-card">
  <div class="student-avatar-lg"><?= mb_substr($student['full_name'], 0, 1) ?></div>
  <div>
    <h2><?= clean($student['full_name']) ?></h2>
    <div class="student-meta">
      <span><?= clean($student['class_name']) ?></span>
      <span><?= clean($student['combination']) ?></span>
      <span><?= clean($student['reg_number']) ?></span>
      <span><?= $student['gender'] === 'M' ? 'Male' : 'Female' ?></span>
      <span>DOB: <?= $student['date_of_birth'] ?? '–' ?></span>
    </div>
  </div>
</div>

<!-- Stats -->
<?php
$avg = count($marks) ? round(array_sum(array_column($marks,'percentage')) / count($marks), 1) : null;
$grade = $avg !== null ? computeGrade($avg) : null;
$attPct = $att ? round($att['days_present']/$att['total_days']*100,1) : null;
?>
<div class="stats-grid" style="margin-bottom:26px">
  <div class="stat-card">
    <div class="stat-label">Average Score</div>
    <div class="stat-value" style="color:<?= $avg >= 70 ? 'var(--green)' : ($avg >= 50 ? 'var(--amber)' : 'var(--red)') ?>"><?= $avg ?? '–' ?>%</div>
    <div class="stat-sub">Term <?= $activeTerm['term_number'] ?></div>
    <div class="stat-icon">📊</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Grade</div>
    <div class="stat-value" style="color:<?= $grade ? gradeColor($grade) : 'var(--text2)' ?>"><?= $grade ?? '–' ?></div>
    <div class="stat-sub"><?= $avg >= 80 ? 'Excellent' : ($avg >= 70 ? 'Very Good' : ($avg >= 60 ? 'Good' : ($avg >= 50 ? 'Pass' : 'Needs Improvement'))) ?></div>
    <div class="stat-icon">🏆</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Attendance</div>
    <div class="stat-value" style="color:<?= $attPct >= 80 ? 'var(--green)' : 'var(--amber)' ?>"><?= $attPct ?? '–' ?>%</div>
    <div class="stat-sub"><?= $att ? $att['days_present'].'/'.$att['total_days'].' days' : 'No data' ?></div>
    <div class="stat-icon">📋</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Remarks</div>
    <div class="stat-value" style="color:var(--accent2)"><?= count($remarks) ?></div>
    <div class="stat-sub">Teacher comments</div>
    <div class="stat-icon">💬</div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Marks – Term <?= $activeTerm['term_number'] ?></h3></div>
    <?php if ($marks): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Subject</th><th class="center">Test/20</th><th class="center">Assign/20</th><th class="center">Exam/80</th><th class="center">Total</th><th class="center">%</th><th class="center">Grade</th></tr></thead>
        <tbody>
          <?php foreach ($marks as $m): $g = computeGrade((float)$m['percentage']); ?>
          <tr>
            <td><?= clean($m['subject_name']) ?></td>
            <td class="center"><?= $m['test_score'] ?></td>
            <td class="center"><?= $m['assignment'] ?></td>
            <td class="center"><?= $m['exam_score'] ?></td>
            <td class="center fw-bold"><?= $m['total'] ?></td>
            <td class="center"><?= $m['percentage'] ?>%</td>
            <td class="center"><?= gradeBadge($g) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?><div class="empty-state"><span class="empty-icon">📝</span><h3>No marks recorded</h3></div><?php endif; ?>
  </div>

  <div>
    <div class="card">
      <div class="card-header"><h3 class="card-title">Progress Across Terms</h3></div>
      <div class="chart-container" style="height:200px"><canvas id="progressChart"></canvas></div>
    </div>
    <div class="card">
      <div class="card-header"><h3 class="card-title">Teacher Remarks</h3></div>
      <?php if ($remarks): ?>
        <?php foreach ($remarks as $r): ?>
        <div class="remark-item">
          <div class="remark-header">
            <span class="remark-subject"><?= clean($r['subject_name']) ?></span>
            <span class="remark-meta"><?= clean($r['teacher_name']) ?></span>
          </div>
          <div class="remark-text"><?= clean($r['comment']) ?></div>
        </div>
        <?php endforeach; ?>
      <?php else: ?><p class="text-muted" style="font-size:.88rem">No remarks this term.</p><?php endif; ?>
    </div>
  </div>
</div>

<script>
new Chart(document.getElementById('progressChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode(array_map(fn($t) => 'Term '.$t['term_number'], $allTerms)) ?>,
    datasets: [{
      label: 'Average %',
      data: <?= json_encode($termData) ?>,
      borderColor: '#4f8ef7', backgroundColor: 'rgba(79,142,247,.1)',
      fill: true, tension: 0.4, pointRadius: 5, spanGaps: true
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero:true, max:100, grid:{color:'rgba(255,255,255,.05)'} },
      x: { grid:{display:false} }
    }
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
