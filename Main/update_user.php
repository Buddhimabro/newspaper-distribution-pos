<?php
session_start();
include "../connection.php";
include "role_helper.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

requireRole('admin');

$userId = intval($_POST['user_id'] ?? 0);
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if ($userId <= 0 || empty($username)) {
    echo json_encode(['success' => false, 'message' => 'User ID and username are required']);
    exit;
}

if (!in_array($role, ['admin', 'operator'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid role']);
    exit;
}

// Prevent removing the last admin
if ($role !== 'admin') {
    $adminCount = Database::search("SELECT COUNT(*) AS c FROM user WHERE role = 'admin' AND user_id != $userId")->fetch_assoc()['c'];
    if ($adminCount < 1) {
        echo json_encode(['success' => false, 'message' => 'Cannot change role — at least one admin must remain']);
        exit;
    }
}

// Check for username conflict
$safeUser = Database::$connection->real_escape_string($username);
$conflict = Database::search("SELECT user_id FROM user WHERE username = '$safeUser' AND user_id != $userId");
if ($conflict->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Username already taken by another user']);
    exit;
}

$safeRole = Database::$connection->real_escape_string($role);

if (!empty($password)) {
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $safeHash = Database::$connection->real_escape_string($hash);
    Database::iud("UPDATE user SET username = '$safeUser', password = '$safeHash', role = '$safeRole' WHERE user_id = $userId");
    logActivity('UPDATE', 'user', $userId, "Updated user '$username' (role: $role, password changed)");
} else {
    Database::iud("UPDATE user SET username = '$safeUser', role = '$safeRole' WHERE user_id = $userId");
    logActivity('UPDATE', 'user', $userId, "Updated user '$username' (role: $role)");
}

echo json_encode(['success' => true, 'message' => 'User updated successfully']);
