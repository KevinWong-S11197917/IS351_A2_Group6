<?php
require_once __DIR__ . '/_init.php';

$input = json_input();
$email = strtolower(trim($input['email'] ?? ''));

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid email']);
    exit;
}

$stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    // Do not reveal whether email exists
    echo json_encode(['message' => 'If the email exists, a reset link has been sent']);
    exit;
}

// Create a reset token and (in real app) send reset link
$resetToken = bin2hex(random_bytes(16));
$expires = time() + 3600; // 1 hour
// Store in session for demo; production should store in DB
if (!isset($_SESSION['password_resets'])) $_SESSION['password_resets'] = [];
$_SESSION['password_resets'][$resetToken] = ['user_id' => $user['id'], 'expires' => $expires];

$resetLink = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . "://" . $_SERVER['HTTP_HOST'] . "/pages/reset-password.html?token=$resetToken";

// Send email (simple PHPMailer usage)
$sent = false;
if (function_exists('send_otp_email')) {
    // reuse send_otp_email with message change
    $subject = 'Password Reset Request';
    $message = "Click the link to reset your password: $resetLink";
    // Basic mail fallback
    $sent = mail($email, $subject, $message, 'From: no-reply@yourdomain.com');
}

echo json_encode(['message' => 'If the email exists, a reset link has been sent']);
