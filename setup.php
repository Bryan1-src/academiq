<?php
require_once __DIR__ . '/config/db.php';

$db = getDB();

$users = $db->query("SELECT id, username, password_hash FROM users")->fetchAll();

$updated = 0;
$alreadyHashed = 0;
$errors = [];

foreach ($users as $user) {
    $hash = $user['password_hash'];
    if (strlen($hash) === 60 && (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2b$'))) {
        $alreadyHashed++;
        continue;
    }
    $newHash = password_hash($hash, PASSWORD_BCRYPT, ['cost' => 10]);
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$newHash, $user['id']]);
    $updated++;
}

$verifyResults = [];
$testCreds = [
    ['admin',  'admin123'],
    ['pierre', 'teacher123'],
    ['jb',     'student123'],
];

foreach ($testCreds as [$uname, $pw]) {
    $stmt = $db->prepare("SELECT password_hash FROM users WHERE username = ?");
    $stmt->execute([$uname]);
    $row = $stmt->fetch();
    if ($row) {
        $ok = password_verify($pw, $row['password_hash']);
        $verifyResults[] = ['username' => $uname, 'password' => $pw, 'ok' => $ok];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AcadIQ Setup</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{background:#0d0f14;color:#e8eaf0;font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
  .card{background:#161a24;border:1px solid #2a3045;border-radius:16px;padding:36px 40px;width:560px;max-width:100%}
  .logo{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:24px}
  .logo span{color:#4f8ef7}
  h2{font-family:'Syne',sans-serif;font-size:1.1rem;margin-bottom:16px}
  .stat{display:flex;gap:12px;margin-bottom:10px;align-items:center;font-size:.9rem}
  .stat-val{font-weight:700;font-size:1.2rem}
  .ok{color:#2dd4a0}.err{color:#f25c5c}.warn{color:#f5a623}
  table{width:100%;border-collapse:collapse;margin:16px 0;font-size:.88rem}
  th{text-align:left;color:#8b90a7;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;padding:8px 10px;border-bottom:1px solid #2a3045}
  td{padding:9px 10px;border-bottom:1px solid #2a3045}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:600}
  .badge-ok{background:rgba(45,212,160,.15);color:#2dd4a0}
  .badge-fail{background:rgba(242,92,92,.15);color:#f25c5c}
  .btn{display:inline-block;margin-top:20px;padding:11px 24px;background:linear-gradient(135deg,#4f8ef7,#7c5cfc);color:#fff;border-radius:8px;text-decoration:none;font-weight:600;font-size:.95rem}
  .section{margin-top:22px;padding-top:18px;border-top:1px solid #2a3045}
  .info{background:#1e2333;border-radius:8px;padding:14px 16px;font-size:.85rem;color:#8b90a7;margin-top:14px;line-height:1.6}
  .info strong{color:#e8eaf0}
</style>
</head>
<body>
<div class="card">
  <div class="logo">Acad<span>IQ</span> Setup</div>

  <h2>Password Hashing Results</h2>

  <div class="stat">
    <div>Passwords hashed now:</div>
    <div class="stat-val ok"><?= $updated ?></div>
  </div>
  <div class="stat">
    <div>Already hashed:</div>
    <div class="stat-val warn"><?= $alreadyHashed ?></div>
  </div>

  <?php if ($updated > 0): ?>
  <div style="background:rgba(45,212,160,.1);border:1px solid rgba(45,212,160,.3);border-radius:8px;padding:12px 14px;color:#2dd4a0;font-size:.88rem;margin-top:12px">
    ✓ Successfully hashed <?= $updated ?> password(s) with bcrypt (cost 10)
  </div>
  <?php elseif ($alreadyHashed > 0): ?>
  <div style="background:rgba(245,166,35,.1);border:1px solid rgba(245,166,35,.3);border-radius:8px;padding:12px 14px;color:#f5a623;font-size:.88rem;margin-top:12px">
    ⚠ All passwords were already hashed — no changes made.
  </div>
  <?php endif; ?>

  <div class="section">
    <h2>Verification Check</h2>
    <table>
      <thead><tr><th>Username</th><th>Password</th><th>Login Test</th></tr></thead>
      <tbody>
        <?php foreach ($verifyResults as $r): ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['username']) ?></strong></td>
          <td><code><?= htmlspecialchars($r['password']) ?></code></td>
          <td>
            <?php if ($r['ok']): ?>
              <span class="badge badge-ok">✓ PASS</span>
            <?php else: ?>
              <span class="badge badge-fail">✕ FAIL</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php $allPassed = !empty($verifyResults) && !in_array(false, array_column($verifyResults, 'ok')); ?>
    <?php if ($allPassed): ?>
      <div style="background:rgba(45,212,160,.1);border:1px solid rgba(45,212,160,.3);border-radius:8px;padding:12px 14px;color:#2dd4a0;font-size:.88rem">
        ✓ All credentials verified! You can now log in.
      </div>
      <a href="/index.php" class="btn">Go to Login →</a>
    <?php else: ?>
      <div style="background:rgba(242,92,92,.1);border:1px solid rgba(242,92,92,.3);border-radius:8px;padding:12px 14px;color:#f25c5c;font-size:.88rem">
        ✕ Some verifications failed. Check DB connection and re-run setup.
      </div>
    <?php endif; ?>
  </div>

  <div class="info">
    <strong>All Demo Credentials:</strong><br>
    🛡 Admin: <strong>admin</strong> / <code>admin123</code><br>
    📘 Teachers: <strong>pierre, alice, david</strong> / <code>teacher123</code><br>
    🧑‍🎓 Students: <strong>jb, amina, eric, grace</strong> / <code>student123</code>
  </div>
</div>
</body>
</html>
