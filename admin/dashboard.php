<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$db       = getDB();
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// ── Stats ──────────────────────────────────────────────────
$totalStudents = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalTeachers = $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalSubjects = $db->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
$totalClasses  = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();

include __DIR__ . '/../includes/header.php';
$termId = (int)($activeTerm['id'] ?? 1);

// Average score this term
$avg = $db->prepare("
    SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100), 1) AS avg_pct
    FROM marks WHERE term_id = ?
");
$avg->execute([$termId]);
$avgPct = $avg->fetchColumn() ?? 0;

// Top students this term
$topStmt = $db->prepare("
    SELECT s.id, u.full_name, c.name AS class_name,
           ROUND(AVG((m.test_score+m.assignment+m.exam_score)/120*100),1) AS avg_pct,
           COALESCE(a.days_present,0) AS present,
           COALESCE(a.total_days,48)  AS total
    FROM students s
    JOIN users u ON u.id = s.user_id
    JOIN classes c ON c.id = s.class_id
    LEFT JOIN marks m ON m.student_id = s.id AND m.term_id = ?
    LEFT JOIN attendance a ON a.student_id = s.id AND a.term_id = ?
    GROUP BY s.id
    ORDER BY avg_pct DESC
    LIMIT 8
");
$topStmt->execute([$termId, $termId]);
$topStudents = $topStmt->fetchAll();

// Subject averages (for chart)
$subStmt = $db->prepare("
    SELECT sub.name, sub.code,
           ROUND(AVG((m.test_score+m.assignment+m.exam_score)/120*100),1) AS avg_pct
    FROM subjects sub
    LEFT JOIN marks m ON m.subject_id = sub.id AND m.term_id = ?
    GROUP BY sub.id
    ORDER BY avg_pct DESC
");
$subStmt->execute([$termId]);
$subjectAvgs = $subStmt->fetchAll();

// Grade distribution
$gradeStmt = $db->prepare("
    SELECT
        SUM(CASE WHEN (test_score+assignment+exam_score)/120*100 >= 80 THEN 1 ELSE 0 END) AS A,
        SUM(CASE WHEN (test_score+assignment+exam_score)/120*100 >= 70
                  AND (test_score+assignment+exam_score)/120*100 < 80 THEN 1 ELSE 0 END) AS B,
        SUM(CASE WHEN (test_score+assignment+exam_score)/120*100 >= 60
                  AND (test_score+assignment+exam_score)/120*100 < 70 THEN 1 ELSE 0 END) AS C,
        SUM(CASE WHEN (test_score+assignment+exam_score)/120*100 >= 50
                  AND (test_score+assignment+exam_score)/120*100 < 60 THEN 1 ELSE 0 END) AS D,
        SUM(CASE WHEN (test_score+assignment+exam_score)/120*100 < 50 THEN 1 ELSE 0 END)  AS F
    FROM marks WHERE term_id = ?
");
$gradeStmt->execute([$termId]);
$gradeDist = $gradeStmt->fetch();
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Students</div>
    <div class="stat-value" style="color:var(--accent)"><?= $totalStudents ?></div>
    <div class="stat-sub">Enrolled 2025</div>
    <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Teachers</div>
    <div class="stat-value" style="color:var(--accent2)"><?= $totalTeachers ?></div>
    <div class="stat-sub">Active Staff</div>
    <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Subjects</div>
    <div class="stat-value" style="color:var(--green)"><?= $totalSubjects ?></div>
    <div class="stat-sub"><?= $totalClasses ?> Classes</div>
    <div class="stat-icon"><i class="fas fa-book-open"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Class Average</div>
    <div class="stat-value" style="color:<?= $avgPct >= 70 ? 'var(--green)' : ($avgPct >= 50 ? 'var(--amber)' : 'var(--red)') ?>">
      <?= $avgPct ?>%
    </div>
    <div class="stat-sub">Term <?= $activeTerm['term_number'] ?? '' ?> overall</div>
    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Performance by Subject</h3></div>
    <div class="chart-container" style="height:240px"><canvas id="subjectChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Grade Distribution</h3></div>
    <div class="chart-container" style="height:240px"><canvas id="gradeChart"></canvas></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Top Performing Students – Term <?= $activeTerm['term_number'] ?? '' ?></h3>
    <a href="/admin/students.php" class="card-action">View All →</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>#</th><th>Student</th><th>Class</th>
        <th class="center">Avg Score</th><th class="center">Grade</th><th>Attendance</th>
      </tr></thead>
      <tbody>
        <?php foreach ($topStudents as $i => $s):
          $grade = computeGrade((float)$s['avg_pct']);
          $attPct = $s['total'] > 0 ? round($s['present'] / $s['total'] * 100) : 0;
        ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td><strong><?= clean($s['full_name']) ?></strong></td>
          <td><span class="badge badge-blue"><?= clean($s['class_name']) ?></span></td>
          <td class="center fw-bold"><?= $s['avg_pct'] ?? '–' ?>%</td>
          <td class="center"><?= gradeBadge($grade) ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="progress-wrap" style="width:70px">
              <div class="progress-bar" style="width:<?= $attPct ?>%;background:<?= $attPct>=80?'var(--green)':($attPct>=60?'var(--amber)':'var(--red)')?>"></div>
              </div>
              <span style="font-size:.8rem"><?= $attPct ?>%</span>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const subjectLabels = <?= json_encode(array_column($subjectAvgs, 'name')) ?>;
const subjectData   = <?= json_encode(array_column($subjectAvgs, 'avg_pct')) ?>;
const gradeData     = <?= json_encode(array_values($gradeDist)) ?>;

new Chart(document.getElementById('subjectChart'), {
  type: 'bar',
  data: {
    labels: subjectLabels,
    datasets: [{
      label: 'Average %', data: subjectData,
      backgroundColor: ['#4f8ef7','#7c5cfc','#2dd4a0','#f5a623','#f25c5c','#a855f7','#ec4899'],
      borderRadius: 6, borderSkipped: false
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero:true, max:100, grid:{color:'rgba(255,255,255,.05)'} },
      x: { grid:{display:false}, ticks:{font:{size:10}} }
    }
  }
});

new Chart(document.getElementById('gradeChart'), {
  type: 'doughnut',
  data: {
    labels: ['A','B','C','D','F'],
    datasets: [{
      data: gradeData,
      backgroundColor: ['#2dd4a0','#4f8ef7','#f5a623','#f5a623','#f25c5c'],
      borderColor: '#1e2333', borderWidth: 3
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false, cutout: '60%',
    plugins: { legend: { position:'right', labels:{font:{size:11}} } }
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
