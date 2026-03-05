<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('admin');
$db = getDB();
$pageTitle = 'Reports';
$activePage = 'reports';
include __DIR__ . '/../includes/header.php';
$termId = (int)($activeTerm['id'] ?? 1);
$allTerms = getAllTerms($db);

// Per-term averages across all subjects
$termAvgs = [];
foreach ($allTerms as $t) {
    $v = $db->prepare("SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE term_id=?");
    $v->execute([$t['id']]);
    $termAvgs[] = $v->fetchColumn() ?? 0;
}

// Subject-wise per-term (radar)
$subjectNames = [];
$radarDatasets = [];
$colors = ['#4f8ef7', '#7c5cfc', '#2dd4a0'];
$subjects = getAllSubjects($db);
foreach ($subjects as $sub) {
    $subjectNames[] = $sub['name'];
}
foreach ($allTerms as $ti => $t) {
    $vals = [];
    foreach ($subjects as $sub) {
        $v = $db->prepare("SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE term_id=? AND subject_id=?");
        $v->execute([$t['id'], $sub['id']]);
        $vals[] = $v->fetchColumn() ?? 0;
    }
    $radarDatasets[] = ['label' => 'Term ' . $t['term_number'], 'data' => $vals, 'borderColor' => $colors[$ti] ?? '#aaa', 'backgroundColor' => str_replace(')', ',0.1)', $colors[$ti] ?? '#aaa')];
}

// Grade dist this term
$gd = $db->prepare("SELECT
  SUM((test_score+assignment+exam_score)/120*100>=80) AS A,
  SUM((test_score+assignment+exam_score)/120*100>=70 AND (test_score+assignment+exam_score)/120*100<80) AS B,
  SUM((test_score+assignment+exam_score)/120*100>=60 AND (test_score+assignment+exam_score)/120*100<70) AS C,
  SUM((test_score+assignment+exam_score)/120*100>=50 AND (test_score+assignment+exam_score)/120*100<60) AS D,
  SUM((test_score+assignment+exam_score)/120*100<50) AS F
  FROM marks WHERE term_id=?");
$gd->execute([$termId]);
$gradeDist = $gd->fetch();

// Attendance summary
$attStmt = $db->prepare("SELECT ROUND(AVG(days_present/total_days*100),1) FROM attendance WHERE term_id=?");
$attStmt->execute([$termId]);
$avgAtt = $attStmt->fetchColumn() ?? 0;

// Heatmap: students × subjects
$heatStudents = $db->query("SELECT s.id,u.full_name FROM students s JOIN users u ON u.id=s.user_id ORDER BY u.full_name")->fetchAll();
?>

<div class="stats-grid" style="margin-bottom:24px">
  <div class="stat-card">
    <div class="stat-label">Term <?= $activeTerm['term_number'] ?> Avg</div>
    <div class="stat-value" style="color:var(--accent)"><?= $termAvgs[array_search($activeTerm, $allTerms)] ?? 0 ?>%</div>
    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Avg Attendance</div>
    <div class="stat-value" style="color:var(--green)"><?= $avgAtt ?>%</div>
    <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">A Grade Students</div>
    <div class="stat-value" style="color:var(--green)"><?= $gradeDist['A'] ?? 0 ?></div>
    <div class="stat-icon"><i class="fas fa-trophy"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Failing Students</div>
    <div class="stat-value" style="color:var(--red)"><?= $gradeDist['F'] ?? 0 ?></div>
    <div class="stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Overall Average Per Term</h3>
    </div>
    <div class="chart-container" style="height:240px"><canvas id="termAvgChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Grade Distribution – Term <?= $activeTerm['term_number'] ?></h3>
    </div>
    <div class="chart-container" style="height:240px"><canvas id="gradeChart"></canvas></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Subject Performance Radar</h3>
  </div>
  <div class="chart-container" style="height:320px"><canvas id="radarChart"></canvas></div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Performance Heatmap – Term <?= $activeTerm['term_number'] ?></h3>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
          <?php foreach ($subjects as $s): ?>
            <th class="center"><?= clean($s['code']) ?></th>
          <?php endforeach; ?>
          <th class="center">Avg</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($heatStudents as $hs):
          $vals = [];
          foreach ($subjects as $sub) {
              $v = $db->prepare("SELECT ROUND((test_score+assignment+exam_score)/120*100,1) FROM marks WHERE student_id=? AND subject_id=? AND term_id=?");
              $v->execute([$hs['id'], $sub['id'], $termId]);
              $vals[$sub['id']] = $v->fetchColumn();
          }
          $valid = array_filter($vals, fn($x) => $x !== false);
          $avg2 = count($valid) ? round(array_sum($valid) / count($valid), 1) : null;
        ?>
          <tr>
            <td><strong><?= clean($hs['full_name']) ?></strong></td>
            <?php foreach ($subjects as $sub): $v = $vals[$sub['id']] ?? false; ?>
              <td class="center" style="<?= $v !== false ? 'background:' . ($v >= 80 ? 'rgba(45,212,160,.15)' : ($v >= 70 ? 'rgba(79,142,247,.1)' : ($v >= 60 ? 'rgba(245,166,35,.1)' : 'rgba(242,92,92,.1)'))) . '!important;color:' . ($v >= 80 ? 'var(--green)' : ($v >= 70 ? 'var(--accent)' : ($v >= 60 ? 'var(--amber)' : 'var(--red)'))) . ';font-weight:600' : '' ?>">
                <?= $v !== false ? $v . '%' : '–' ?>
              </td>
            <?php endforeach; ?>
            <td class="center fw-bold"><?= $avg2 !== null ? $avg2 . '%' : '–' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  new Chart(document.getElementById('termAvgChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode(array_map(fn($t) => 'Term ' . $t['term_number'] . ' ' . $t['academic_year'], $allTerms)) ?>,
      datasets: [{
        label: 'Class Average %',
        data: <?= json_encode($termAvgs) ?>,
        borderColor: '#4f8ef7',
        backgroundColor: 'rgba(79,142,247,.1)',
        fill: true,
        tension: 0.4,
        pointRadius: 5,
        spanGaps: true
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          max: 100,
          grid: {
            color: 'rgba(255,255,255,.05)'
          }
        },
        x: {
          grid: {
            display: false
          }
        }
      }
    }
  });

  new Chart(document.getElementById('gradeChart'), {
    type: 'doughnut',
    data: {
      labels: ['A', 'B', 'C', 'D', 'F'],
      datasets: [{
        data: <?= json_encode(array_values($gradeDist)) ?>,
        backgroundColor: ['#2dd4a0', '#4f8ef7', '#f5a623', '#f5a623', '#f25c5c'],
        borderColor: '#1e2333',
        borderWidth: 3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '60%',
      plugins: {
        legend: {
          position: 'right',
          labels: {
            font: {
              size: 11
            }
          }
        }
      }
    }
  });

  new Chart(document.getElementById('radarChart'), {
    type: 'radar',
    data: {
      labels: <?= json_encode($subjectNames) ?>,
      datasets: <?= json_encode($radarDatasets) ?>
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        r: {
          beginAtZero: true,
          max: 100,
          grid: {
            color: 'rgba(255,255,255,.08)'
          },
          ticks: {
            color: '#8b90a7',
            stepSize: 20
          },
          pointLabels: {
            color: '#8b90a7',
            font: {
              size: 11
            }
          }
        }
      },
      plugins: {
        legend: {
          labels: {
            color: '#8b90a7'
          }
        }
      }
    }
  });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
