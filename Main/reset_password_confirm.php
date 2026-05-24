<?php
session_start();
include "../connection.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$token = $input['token'] ?? '';
$password = $input['password'] ?? '';

if (empty($token) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Validate token
$reset = Database::search("SELECT user_id, expires_at FROM password_resets WHERE token = '" . Database::$connection->real_escape_string($token) . "' AND expires_at > NOW()");

if ($reset->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired reset link']);
    exit;
}

$resetData = $reset->fetch_assoc();
$userId = $resetData['user_id'];

// Get username for logging
$user = Database::search("SELECT username FROM user WHERE user_id = $userId");
$userData = $user->fetch_assoc();
$username = $userData['username'] ?? 'unknown';

// Hash new password
$hash = password_hash($password, PASSWORD_BCRYPT);
$safeHash = Database::$connection->real_escape_string($hash);

// Update password
Database::iud("UPDATE user SET password = '$safeHash' WHERE user_id = $userId");

// Delete the reset token
Database::iud("DELETE FROM password_resets WHERE token = '" . Database::$connection->real_escape_string($token) . "'");

// Log the action
logActivity('PASSWORD_RESET', 'user', $userId, "User '$username' reset their password via forgot password link");

echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
