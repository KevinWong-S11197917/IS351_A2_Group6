<?php
require_once __DIR__ . '/_init.php';

$input = json_input();
$fullName = trim($input['fullName'] ?? '');
$email = strtolower(trim($input['email'] ?? ''));
$phone = trim($input['phone'] ?? '');
$address = trim($input['address'] ?? '');
$password = $input['password'] ?? '';

// Validation
if (!$fullName || !$email || !$phone || !$address || !$password) {
    http_response_code(400);
    echo json_encode(['message' => 'All fields are required']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid email address']);
    exit;
}
if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['message' => 'Password must be at least 8 characters']);
    exit;
}

// Check if email already exists
$stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['message' => 'Email already registered']);
    exit;
}

// Hash password and insert user (role_id = 3 for Guest)
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$sql = "INSERT INTO users (username, email, password_hash, full_name, phone, address, role_id, is_active, email_verified, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 3, 1, 0, NOW())";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email, $email, $passwordHash, $fullName, $phone, $address]);

http_response_code(201);
echo json_encode(['message' => 'Registration successful. Please login.']);