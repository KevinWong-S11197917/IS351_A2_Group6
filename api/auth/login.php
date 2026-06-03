<?php
require_once __DIR__ . '/_init.php';

$input = json_input();
$email = strtolower(trim($input['email'] ?? ''));
$password = $input['password'] ?? '';
$rememberMe = !empty($input['rememberMe']);

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['message' => 'Email and password required']);
    exit;
}

// Get user with role name (join roles table)
$stmt = $pdo->prepare("
    SELECT u.*, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    WHERE u.email = ?
");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    // Log failed attempt
    $stmt = $pdo->prepare("INSERT INTO login_attempts (username, email, ip_address, user_agent, attempt_result, failure_reason)
                           VALUES (?, ?, ?, ?, 'Failed', 'Invalid credentials')");
    $stmt->execute([$email, $email, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);

    // Account lockout check
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempt_result = 'Failed' AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->execute([$email]);
    $failedCount = $stmt->fetchColumn();
    if ($failedCount >= 5) {
        // lock account for 15 minutes
        $pdo->prepare("UPDATE users SET account_locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE email = ?")->execute([$email]);
        http_response_code(403);
        echo json_encode(['message' => 'Account locked due to too many failures. Try after 15 minutes.']);
        exit;
    }

    http_response_code(401);
    echo json_encode(['message' => 'Invalid credentials']);
    exit;
}

// Check if account is locked
if ($user['account_locked_until'] && strtotime($user['account_locked_until']) > time()) {
    http_response_code(403);
    echo json_encode(['message' => 'Account temporarily locked. Try again later.']);
    exit;
}

if (!$user['is_active']) {
    http_response_code(403);
    echo json_encode(['message' => 'Account disabled. Contact admin.']);
    exit;
}

// Generate OTP and store in two_factor_auth table
$otp = sprintf("%06d", mt_rand(0, 999999));
$expiry = date('Y-m-d H:i:s', time() + 600); // 10 minutes

$stmt = $pdo->prepare("INSERT INTO two_factor_auth (user_id, otp_code, otp_expiry, ip_address, user_agent)
                       VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$user['user_id'], $otp, $expiry, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);

// Send OTP email
$sent = send_otp_email($user['email'], $otp);
if (!$sent) {
    http_response_code(500);
    echo json_encode(['message' => 'Failed to send OTP email. Please try again.']);
    exit;
}

// Create temporary session ID (stored in PHP session, not database)
$_SESSION['temp_auth'] = [
    'user_id' => $user['user_id'],
    'expires' => time() + 600
];

echo json_encode([
    'requires_2fa' => true,
    'message' => 'OTP sent to your email'
]);