<?php
session_start();
include "../connection.php";
include "role_helper.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

requireRole('admin');

$userId = intval($_POST['user_id'] ?? 0);

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

// Prevent deleting yourself
if ($userId == ($_SESSION['user_id'] ?? 0)) {
    echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
    exit;
}

// Prevent deleting the last admin
$user = Database::search("SELECT username, role FROM user WHERE user_id = $userId");
if ($user->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}
$userData = $user->fetch_assoc();

if ($userData['role'] === 'admin') {
    $adminCount = Database::search("SELECT COUNT(*) AS c FROM user WHERE role = 'admin'")->fetch_assoc()['c'];
    if ($adminCount <= 1) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete the last admin account']);
        exit;
    }
}

Database::iud("DELETE FROM user WHERE user_id = $userId");
logActivity('DELETE', 'user', $userId, "Deleted user '{$userData['username']}' (role: {$userData['role']})");

echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
