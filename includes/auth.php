<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
    ]);
}

require_once __DIR__ . '/../config/db.php';

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('/index.php');
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles, true)) {
        redirect('/index.php?error=access_denied');
    }
}

function currentUser(): array {
    return $_SESSION['user'] ?? [];
}

function currentRole(): string {
    return $_SESSION['role'] ?? '';
}

function isAdmin(): bool   { return currentRole() === 'admin'; }
function isTeacher(): bool { return currentRole() === 'teacher'; }
function isStudent(): bool { return currentRole() === 'student'; }

function attemptLogin(string $username, string $password): array {
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT u.*, r.name AS role
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.username = ?
        LIMIT 1
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    $hash = $user['password_hash'];
    $isHashed = strlen($hash) === 60 && str_starts_with($hash, '$2');
    $valid = $isHashed
        ? password_verify($password, $hash)
        : ($password === $hash);

    if (!$valid) {
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    if (!$isHashed) {
        $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
           ->execute([password_hash($password, PASSWORD_BCRYPT), $user['id']]);
    }

    session_regenerate_id(true);

    $_SESSION['user_id']  = $user['id'];
    $_SESSION['role']     = $user['role'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user']     = [
        'id'        => $user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
        'username'  => $user['username'],
    ];

    if ($user['role'] === 'student') {
        $s = $db->prepare("SELECT id FROM students WHERE user_id = ?");
        $s->execute([$user['id']]);
        $_SESSION['student_id'] = $s->fetchColumn();
    }
    if ($user['role'] === 'teacher') {
        $t = $db->prepare("SELECT id FROM teachers WHERE user_id = ?");
        $t->execute([$user['id']]);
        $_SESSION['teacher_id'] = $t->fetchColumn();
    }

    return ['success' => true];
}

function doLogout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    redirect('/index.php');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfVerify(): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die(json_encode(['error' => 'CSRF token mismatch']));
    }
}

function clean(mixed $v): string {
    return htmlspecialchars(trim((string)$v), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(mixed $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
