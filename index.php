<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/' . currentRole() . '/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = attemptLogin(trim($_POST['username'] ?? ''), $_POST['password'] ?? '');
    if ($result['success']) {
        redirect('/' . currentRole() . '/dashboard.php');
    }
    $error = $result['message'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Academic Progress Tracker – Sign In</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/assets/css/main.css">
<style>
  .demo-box{background:var(--surface2);border-radius:var(--radius-sm);padding:14px 16px;margin-top:20px;font-size:.82rem;line-height:1.8}
  .demo-box strong{color:var(--text)}
  .demo-row{display:flex;gap:16px;flex-wrap:wrap}
  .demo-cred{background:var(--surface3);border-radius:6px;padding:6px 10px}
</style>
</head>
<body>
<div id="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="login-logo-icon"><i class="fas fa-user-graduate"></i></div>
      <div class="login-logo-text" style="font-size:1rem">Academic Progress <span style="color:var(--accent)">Tracker</span></div>
    </div>
    <h2 style="font-size:1.4rem;margin-bottom:6px">Welcome back</h2>
    <p style="color:var(--text2);font-size:.9rem;margin-bottom:26px">Sign in to your academic dashboard</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= clean($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'access_denied'): ?>
      <div class="alert alert-error">Access denied. You don't have permission for that page.</div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-group">
        <label class="field-label">Username</label>
        <input class="input-field" type="text" name="username"
               value="<?= clean($_POST['username'] ?? '') ?>"
               placeholder="Enter your username" required autofocus>
      </div>
      <div class="form-group">
        <label class="field-label">Password</label>
        <input class="input-field" type="password" name="password" placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;padding:13px;font-size:1rem">
        Sign In →
      </button>
    </form>

    
  </div>
</div>
</body>
</html>
