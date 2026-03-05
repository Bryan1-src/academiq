<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$db         = getDB();
$pageTitle  = 'Students';
$activePage = 'students';
$msg        = '';

// ── Handle POST actions ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $username  = trim($_POST['username'] ?? '');
        $password  = $_POST['password'] ?? '';
        $fullName  = trim($_POST['full_name'] ?? '');
        $regNumber = trim($_POST['reg_number'] ?? '');
        $classId   = (int)($_POST['class_id'] ?? 0);
        $combo     = trim($_POST['combination'] ?? '');
        $gender    = $_POST['gender'] ?? 'M';
        $dob       = $_POST['dob'] ?? null;

        if ($username && $password && $fullName && $regNumber && $classId) {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("INSERT INTO users (username,password_hash,role_id,full_name) VALUES (?,?,3,?)");
                $stmt->execute([$username, password_hash($password, PASSWORD_BCRYPT), $fullName]);
                $userId = $db->lastInsertId();

                $stmt2 = $db->prepare("INSERT INTO students (user_id,reg_number,class_id,combination,gender,date_of_birth) VALUES (?,?,?,?,?,?)");
                $stmt2->execute([$userId, $regNumber, $classId, $combo, $gender, $dob ?: null]);
                $db->commit();
                $msg = alertHtml('success', "Student <strong>$fullName</strong> added successfully.");
            } catch (PDOException $e) {
                $db->rollBack();
                $msg = alertHtml('error', 'Error: ' . $e->getMessage());
            }
        } else {
            $msg = alertHtml('error', 'Please fill all required fields.');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['student_id'] ?? 0);
        $db->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);
        $msg = alertHtml('success', 'Student deleted.');
    }
}

// ── Search / filter ──────────────────────────────────────────
$search  = trim($_GET['q'] ?? '');
$classFilter = (int)($_GET['class_id'] ?? 0);

$where  = 'WHERE 1=1';
$params = [];
if ($search) {
    $where .= ' AND (u.full_name LIKE ? OR s.reg_number LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($classFilter) {
    $where .= ' AND s.class_id = ?';
    $params[] = $classFilter;
}

include __DIR__ . '/../includes/header.php';
$termId = (int)($activeTerm['id'] ?? 1);

$students = $db->prepare("
    SELECT s.*, u.full_name, u.email, c.name AS class_name
    FROM students s
    JOIN users u ON u.id = s.user_id
    JOIN classes c ON c.id = s.class_id
    $where
    ORDER BY u.full_name
");
$students->execute($params);
$students = $students->fetchAll();

$classes = getAllClasses($db);
?>

<?= $msg ?>

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:20px;flex-wrap:wrap">
  <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap">
    <input class="input-field" style="width:220px" name="q" value="<?= clean($search) ?>" placeholder="Search name / reg…">
    <select class="select-field" style="width:160px" name="class_id">
      <option value="">All Classes</option>
      <?php foreach ($classes as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $c['id'] == $classFilter ? 'selected' : '' ?>><?= clean($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
    <?php if ($search || $classFilter): ?><a href="/admin/students.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
  </form>
  <button class="btn btn-accent btn-sm" onclick="document.getElementById('add-modal').style.display='flex'">+ Add Student</button>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Students <span class="text-muted" style="font-size:.82rem">(<?= count($students) ?>)</span></h3>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Reg No.</th><th>Name</th><th>Class</th><th>Combination</th>
        <th class="center">Gender</th><th class="center">Avg T<?= $activeTerm['term_number'] ?? '' ?></th>
        <th class="center">Grade</th><th>Actions</th>
      </tr></thead>
      <tbody>
        <?php foreach ($students as $s):
          $avgStmt = $db->prepare("SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE student_id=? AND term_id=?");
          $avgStmt->execute([$s['id'], $termId]);
          $avg = $avgStmt->fetchColumn();
          $grade = $avg !== null ? computeGrade((float)$avg) : null;
        ?>
        <tr>
          <td style="font-size:.8rem;color:var(--text2)"><?= clean($s['reg_number']) ?></td>
          <td><strong><?= clean($s['full_name']) ?></strong></td>
          <td><span class="badge badge-blue"><?= clean($s['class_name']) ?></span></td>
          <td><?= clean($s['combination']) ?></td>
          <td class="center"><?= $s['gender'] === 'M' ? '♂' : '♀' ?></td>
          <td class="center fw-bold"><?= $avg !== null ? $avg.'%' : '–' ?></td>
          <td class="center"><?= $grade ? gradeBadge($grade) : '–' ?></td>
          <td>
            <a href="/admin/student_report.php?id=<?= $s['id'] ?>&term_id=<?= $termId ?>" class="btn btn-ghost btn-sm">Report</a>
            <form method="POST" style="display:inline" onsubmit="return confirmDelete('<?= clean($s['full_name']) ?>')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
              <button class="btn btn-danger btn-sm">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($students)): ?>
          <tr><td colspan="8"><div class="empty-state"><span class="empty-icon"><i class="fas fa-user-graduate"></i></span><h3>No students found</h3></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD STUDENT MODAL -->
<div id="add-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:30px;width:560px;max-width:95vw;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.5)">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:22px">
      <h3>Add New Student</h3>
      <button onclick="document.getElementById('add-modal').style.display='none'" style="background:none;border:none;color:var(--text2);cursor:pointer;font-size:1.2rem"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <div class="form-group"><label class="field-label">Full Name *</label><input class="input-field" name="full_name" required placeholder="Full name"></div>
        <div class="form-group"><label class="field-label">Reg Number *</label><input class="input-field" name="reg_number" required placeholder="STD-XXX"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="field-label">Username *</label><input class="input-field" name="username" required placeholder="Login username"></div>
        <div class="form-group"><label class="field-label">Password *</label><input class="input-field" type="password" name="password" required placeholder="Initial password"></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="field-label">Class *</label>
          <select class="select-field" name="class_id" required>
            <option value="">– Select –</option>
            <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= clean($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="field-label">Combination</label><input class="input-field" name="combination" placeholder="e.g. PCB"></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="field-label">Gender</label>
          <select class="select-field" name="gender"><option value="M">Male</option><option value="F">Female</option></select>
        </div>
        <div class="form-group"><label class="field-label">Date of Birth</label><input class="input-field" type="date" name="dob"></div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:10px">
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('add-modal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-accent btn-sm">Add Student</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
