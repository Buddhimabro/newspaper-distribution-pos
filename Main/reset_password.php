<?php
session_start();
include "../connection.php";
include "role_helper.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

requireRole('admin');

$userId = intval($_POST['user_id'] ?? 0);
$password = $_POST['password'] ?? '';

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Verify user exists
$user = Database::search("SELECT username FROM user WHERE user_id = $userId");
if ($user->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}
$username = $user->fetch_assoc()['username'];

$hash = password_hash($password, PASSWORD_BCRYPT);
$safeHash = Database::$connection->real_escape_string($hash);

Database::iud("UPDATE user SET password = '$safeHash' WHERE user_id = $userId");
logActivity('RESET_PASSWORD', 'user', $userId, "Password reset for user '$username'");

echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
