<?php
require_once __DIR__ . '/_init.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.html');
    exit;
}

// Verify session token from database (extra security)
$stmt = $pdo->prepare("SELECT user_id, expires_at FROM sessions WHERE session_id = ? AND session_token = ?");
$stmt->execute([session_id(), $_SESSION['session_token']]);
$session = $stmt->fetch();
if (!$session || strtotime($session['expires_at']) < time()) {
    session_destroy();
    header('Location: /login.html');
    exit;
}

// Get user role
$stmt = $pdo->prepare("SELECT r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

// Redirect to appropriate dashboard
switch ($role) {
    case 'Admin':
        header('Location: /admin/dashboard.php');
        break;
    case 'Receptionist':
        header('Location: /reception/dashboard.php');
        break;
    default:
        header('Location: /guest/dashboard.php');
}
exit;