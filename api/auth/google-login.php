<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/vendor/autoload.php';  // Google client

$input = json_input();
$id_token = $input['id_token'] ?? '';

if (!$id_token) {
    http_response_code(400);
    echo json_encode(['message' => 'Missing Google ID token']);
    exit;
}

// Verify token with Google
$client = new Google_Client(['client_id' => '407281119523-44gukqhgcnsmqv1rahsb3el6jhm7nbi3.apps.googleusercontent.com']);
$payload = $client->verifyIdToken($id_token);
if (!$payload) {
    http_response_code(401);
    echo json_encode(['message' => 'Invalid Google token']);
    exit;
}

$email = strtolower($payload['email']);
$fullName = $payload['name'] ?? '';
$googleId = $payload['sub'];

// Check if user exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // Create new user with Google ID, role Guest (role_id = 3)
    $stmt = $pdo->prepare("INSERT INTO users (username, email, full_name, google_id, role_id, is_active, email_verified, created_at)
                           VALUES (?, ?, ?, ?, 3, 1, 1, NOW())");
    $stmt->execute([$email, $email, $fullName, $googleId]);
    $userId = $pdo->lastInsertId();
} else {
    $userId = $user['user_id'];
    // Link Google ID if not already set
    if (empty($user['google_id'])) {
        $pdo->prepare("UPDATE users SET google_id = ? WHERE user_id = ?")->execute([$googleId, $userId]);
    }
}

// Clear any previous failed attempts
$pdo->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]);

// Update last login
$pdo->prepare("UPDATE users SET last_login = NOW(), failed_login_attempts = 0, account_locked_until = NULL WHERE user_id = ?")->execute([$userId]);

// Create session
$sessionToken = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', time() + 7200);
$sessionId = session_id();

$stmt = $pdo->prepare("INSERT INTO sessions (session_id, user_id, session_token, ip_address, user_agent, last_activity, expires_at)
                       VALUES (?, ?, ?, ?, ?, NOW(), ?)");
$stmt->execute([$sessionId, $userId, $sessionToken, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $expiresAt]);

$_SESSION['user_id'] = $userId;
$_SESSION['session_token'] = $sessionToken;

// Get role name
$stmt = $pdo->prepare("SELECT r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?");
$stmt->execute([$userId]);
$role = $stmt->fetchColumn();

echo json_encode([
    'success' => true,
    'user' => [
        'id' => $userId,
        'full_name' => $fullName,
        'email' => $email,
        'role' => $role
    ]
]);