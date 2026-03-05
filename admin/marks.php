<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$db = getDB();
$pageTitle = 'All Marks';
$activePage = 'marks';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    if (($_POST['action'] ?? '') === 'delete') {
        $db->prepare("DELETE FROM marks WHERE id = ?")->execute([(int)$_POST['mark_id']]);
        $msg = alertHtml('success', 'Mark deleted.');
    }
}

include __DIR__ . '/../includes/header.php';
$termId = (int)($activeTerm['id'] ?? 1);
$filterSub = (int)($_GET['subject_id'] ?? 0);

$where = 'WHERE m.term_id = ?';
$params = [$termId];
if ($filterSub) {
    $where .= ' AND m.subject_id = ?';
    $params[] = $filterSub;
}

$marks = $db->prepare("
    SELECT vm.*, u.full_name AS student_name, s2.name AS subject_name, s2.code,
           c.name AS class_name
    FROM v_marks vm
    JOIN marks m ON m.id = vm.id
    JOIN students st ON st.id = vm.student_id
    JOIN users u ON u.id = st.user_id
    JOIN classes c ON c.id = st.class_id
    JOIN subjects s2 ON s2.id = vm.subject_id
    $where
    ORDER BY u.full_name, s2.name
");
$marks->execute($params);
$marks = $marks->fetchAll();
$subjects = getAllSubjects($db);
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
  <form method="GET" style="display:flex;gap:8px">
    <select class="select-field" name="subject_id" style="width:180px">
      <option value="">All Subjects</option>
      <?php foreach ($subjects as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $s['id'] == $filterSub ? 'selected' : '' ?>><?= clean($s['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
  </form>
  <span class="text-muted" style="font-size:.85rem"><?= count($marks) ?> records – Term <?= $activeTerm['term_number'] ?? '' ?></span>
</div>

<?= $msg ?>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
          <th>Class</th>
          <th>Subject</th>
          <th class="center">Test/20</th>
          <th class="center">Assign/20</th>
          <th class="center">Exam/80</th>
          <th class="center">Total/120</th>
          <th class="center">%</th>
          <th class="center">Grade</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($marks as $m): ?>
          <tr>
            <td><?= clean($m['student_name']) ?></td>
            <td><span class="badge badge-blue"><?= clean($m['class_name']) ?></span></td>
            <td><span class="badge badge-purple"><?= clean($m['code']) ?></span> <?= clean($m['subject_name']) ?></td>
            <td class="center"><?= $m['test_score'] ?></td>
            <td class="center"><?= $m['assignment'] ?></td>
            <td class="center"><?= $m['exam_score'] ?></td>
            <td class="center fw-bold"><?= $m['total'] ?></td>
            <td class="center"><?= $m['percentage'] ?>%</td>
            <td class="center"><?= gradeBadge($m['grade']) ?></td>
            <td>
              <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="mark_id" value="<?= $m['id'] ?>">
                <button class="btn btn-danger btn-sm"><i class="fas fa-times"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($marks)): ?>
          <tr>
            <td colspan="10">
              <div class="empty-state"><span class="empty-icon"><i class="fas fa-pen-to-square"></i></span>
                <h3>No marks found</h3>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
