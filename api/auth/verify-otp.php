<?php
require_once __DIR__ . '/_init.php';

session_start(); // already started in _init, but ensure
$input = json_input();
$otp = trim($input['otp'] ?? '');

if (!$otp || !isset($_SESSION['temp_auth']) || $_SESSION['temp_auth']['expires'] < time()) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid or expired OTP session']);
    exit;
}

$userId = $_SESSION['temp_auth']['user_id'];

// Verify OTP from database
$stmt = $pdo->prepare("SELECT tfa_id, otp_code, otp_expiry FROM two_factor_auth 
                       WHERE user_id = ? AND is_used = 0 AND otp_expiry > NOW()
                       ORDER BY tfa_id DESC LIMIT 1");
$stmt->execute([$userId]);
$otpRecord = $stmt->fetch();

if (!$otpRecord || $otpRecord['otp_code'] !== $otp) {
    http_response_code(401);
    echo json_encode(['message' => 'Invalid OTP code']);
    exit;
}

// Mark OTP as used
$pdo->prepare("UPDATE two_factor_auth SET is_used = 1 WHERE tfa_id = ?")->execute([$otpRecord['tfa_id']]);

// Clear failed login attempts for this user
$pdo->prepare("DELETE FROM login_attempts WHERE email = (SELECT email FROM users WHERE user_id = ?)")->execute([$userId]);

// Update last login
$pdo->prepare("UPDATE users SET last_login = NOW(), failed_login_attempts = 0, account_locked_until = NULL WHERE user_id = ?")->execute([$userId]);

// Create secure session
$sessionToken = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', time() + 7200); // 2 hours

$stmt = $pdo->prepare("INSERT INTO sessions (session_id, user_id, session_token, ip_address, user_agent, last_activity, expires_at)
                       VALUES (?, ?, ?, ?, ?, NOW(), ?)");
$sessionId = session_id();
$stmt->execute([$sessionId, $userId, $sessionToken, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $expiresAt]);

// Store session in $_SESSION for easy access
$_SESSION['user_id'] = $userId;
$_SESSION['session_token'] = $sessionToken;
unset($_SESSION['temp_auth']);

// Get user data for frontend
$stmt = $pdo->prepare("SELECT u.user_id, u.full_name, u.email, r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

echo json_encode([
    'success' => true,
    'user' => [
        'id' => $user['user_id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role_name']
    ]
]);