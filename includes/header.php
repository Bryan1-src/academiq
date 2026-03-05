<?php
// includes/header.php – shared HTML head + sidebar
// Expects: $pageTitle (string), $activePage (string)
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle ?? 'Academic Progress Tracker') ?> – Academic Progress Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
<div class="app-layout">

  <!-- ── SIDEBAR ── -->
  <nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <a href="/<?= currentRole() ?>/dashboard.php" class="sidebar-logo">
        <div class="sidebar-logo-icon"><i class="fas fa-user-graduate"></i></div>
        <span style="font-size:0.95rem">Academic Progress <span style="color:var(--accent)">Tracker</span></span>
      </a>
      <div class="sidebar-role">
        <span class="role-badge"><?= ucfirst(currentRole()) ?></span>
      </div>
    </div>

    <div class="sidebar-nav">
<?php
$role = currentRole();

$menus = [
  'admin' => [
    'Overview'   => [
      ['dashboard',         'fa-gauge-high', 'Dashboard',         '/admin/dashboard.php'],
      ['reports',           'fa-file-waveform', 'Reports',            '/admin/reports.php'],
    ],
    'Management' => [
      ['students',          'fa-user-graduate', 'Students',          '/admin/students.php'],
      ['teachers',          'fa-user-tie', 'Teachers',          '/admin/teachers.php'],
      ['subjects',          'fa-book-open', 'Subjects',           '/admin/subjects.php'],
      ['classes',           'fa-user-graduate', 'Classes',            '/admin/classes.php'],
    ],
    'Academic'   => [
      ['marks',             'fa-pen-to-square', 'All Marks',          '/admin/marks.php'],
      ['attendance',        'fa-clipboard-list', 'Attendance',         '/admin/attendance.php'],
      ['terms',             'fa-calendar-days', 'Terms',              '/admin/terms.php'],
    ],
  ],
  'teacher' => [
    'Overview' => [
      ['dashboard',         'fa-gauge-high', 'Dashboard',          '/teacher/dashboard.php'],
    ],
    'Manage' => [
      ['enter-marks',       'fa-pen-to-square', 'Enter Marks',        '/teacher/enter_marks.php'],
      ['attendance',        'fa-clipboard-list', 'Attendance',         '/teacher/attendance.php'],
      ['remarks',           'fa-comment-dots', 'Remarks',            '/teacher/remarks.php'],
    ],
    'View' => [
      ['my-students',       'fa-user-graduate', 'My Students',       '/teacher/my_students.php'],
    ],
  ],
  'student' => [
    'My Progress' => [
      ['dashboard',         'fa-gauge-high', 'Dashboard',          '/student/dashboard.php'],
      ['marks',             'fa-pen-to-square', 'My Marks',           '/student/marks.php'],
      ['attendance',        'fa-clipboard-list', 'Attendance',         '/student/attendance.php'],
      ['remarks',           'fa-comment-dots', 'Remarks',            '/student/remarks.php'],
      ['progress',          'fa-chart-line', 'Progress Chart',     '/student/progress.php'],
    ],
  ],
];

foreach ($menus[$role] ?? [] as $section => $items): ?>
      <div class="nav-section-label"><?= $section ?></div>
  <?php foreach ($items as [$id, $icon, $label, $href]): ?>
      <a href="<?= $href ?>" class="nav-item <?= ($activePage ?? '') === $id ? 'active' : '' ?>">
        <span class="nav-icon"><i class="fas <?= $icon ?>"></i></span><?= $label ?>
      </a>
  <?php endforeach; ?>
<?php endforeach; ?>
    </div>

    <div class="sidebar-footer">
      <div class="user-info">
        <div class="user-avatar"><?= mb_substr(currentUser()['full_name'], 0, 1) ?></div>
        <div>
          <div class="user-name"><?= clean(currentUser()['full_name']) ?></div>
          <div class="user-email"><?= clean(currentUser()['email'] ?? '') ?></div>
        </div>
      </div>
      <a href="/logout.php" class="btn-logout">← Sign Out</a>
    </div>
  </nav>

  <div class="overlay-bg" id="overlay-bg" onclick="closeSidebar()"></div>

  <!-- ── MAIN ── -->
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="openSidebar()">☰</button>
        <h1 class="page-title"><?= clean($pageTitle ?? 'Dashboard') ?></h1>
      </div>
      <div class="topbar-right">
        <?php
        $db    = getDB();
        $terms = getAllTerms($db);
        $selTerm = $_GET['term_id'] ?? ($_SESSION['active_term_id'] ?? ($terms[1]['id'] ?? 2));
        ?>
        <form method="GET" style="display:flex;align-items:center;gap:7px;background:var(--surface2);padding:5px 10px;border-radius:8px">
          <span style="font-size:.82rem;color:var(--text)"><i class="fas fa-calendar-days"></i></span>
          <select name="term_id" class="select-inline" onchange="this.form.submit()">
            <?php foreach ($terms as $t): ?>
              <option value="<?= $t['id'] ?>" <?= $t['id'] == $selTerm ? 'selected' : '' ?> >
                Term <?= $t['term_number'] ?> – <?= $t['academic_year'] ?>
                
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
    </div>
    <div class="content-area">
<?php
// Store selected term in session
if (isset($_GET['term_id'])) {
    $_SESSION['active_term_id'] = (int)$_GET['term_id'];
}
$activeTerm = getTermById($db, (int)$selTerm) ?? ($terms[0] ?? null);
