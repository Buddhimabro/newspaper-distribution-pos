<?php
session_start();
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$username = Database::$connection->real_escape_string($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please enter username and password']);
    exit;
}

$rs = Database::search("SELECT * FROM user WHERE username = '$username'");

if ($rs->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    exit;
}

$user = $rs->fetch_assoc();

// Check password (bcrypt hash)
if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    exit;
}

// Set session
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'] ?? 'admin';
$_SESSION['logged_in'] = true;

include "activity_log_helper.php";
logActivity('LOGIN', 'user', $user['user_id'], "User '{$user['username']}' logged in");

echo json_encode(['success' => true, 'username' => $user['username']]);
