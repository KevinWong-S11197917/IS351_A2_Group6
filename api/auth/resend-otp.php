<?php
require_once __DIR__ . '/_init.php';

$input = json_input();
$sessionId = $input['session_id'] ?? '';

if (!$sessionId) {
    http_response_code(400);
    echo json_encode(['message' => 'Missing session_id']);
    exit;
}

$temp = $_SESSION['temp_sessions'][$sessionId] ?? null;
if (!$temp) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid or expired session']);
    exit;
}

$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$expires = time() + 600;
$_SESSION['temp_sessions'][$sessionId]['otp'] = $otp;
$_SESSION['temp_sessions'][$sessionId]['expires'] = $expires;

// find user email
$stmt = $pdo->prepare('SELECT email FROM users WHERE id = :id');
$stmt->execute([':id' => $temp['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    http_response_code(500);
    echo json_encode(['message' => 'User not found']);
    exit;
}

$sent = send_otp_email($user['email'], $otp);
if (!$sent) {
    http_response_code(500);
    echo json_encode(['message' => 'Failed to send OTP email']);
    exit;
}

echo json_encode(['message' => 'OTP resent']);
