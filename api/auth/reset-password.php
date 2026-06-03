<?php
require_once __DIR__ . '/_init.php';

$input = json_input();
$token = $input['token'] ?? '';
$password = $input['password'] ?? '';

if (!$token || !$password) {
    http_response_code(400);
    echo json_encode(['message' => 'Missing token or password']);
    exit;
}

$reset = $_SESSION['password_resets'][$token] ?? null;
if (!$reset || $reset['expires'] < time()) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid or expired token']);
    exit;
}

$userId = $reset['user_id'];
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('UPDATE users SET password_hash = :ph WHERE id = :id');
$stmt->execute([':ph' => $passwordHash, ':id' => $userId]);

// remove the token
unset($_SESSION['password_resets'][$token]);

echo json_encode(['message' => 'Password reset successful']);
