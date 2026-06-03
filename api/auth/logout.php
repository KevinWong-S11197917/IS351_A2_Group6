<?php
require_once __DIR__ . '/_init.php';

session_start();
if (isset($_SESSION['user_id'])) {
    // Remove session record from database
    $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_id = ?");
    $stmt->execute([session_id()]);
}
session_destroy();
echo json_encode(['success' => true, 'message' => 'Logged out']);