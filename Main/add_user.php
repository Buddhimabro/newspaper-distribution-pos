<?php
session_start();
include "../connection.php";
include "role_helper.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

requireRole('admin');

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'operator';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Username and password are required']);
    exit;
}

if (!in_array($role, ['admin', 'operator'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid role']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Check if username already exists
$safeUser = Database::$connection->real_escape_string($username);
$existing = Database::search("SELECT user_id FROM user WHERE username = '$safeUser'");
if ($existing->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Username already exists']);
    exit;
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$safeHash = Database::$connection->real_escape_string($hash);
$safeRole = Database::$connection->real_escape_string($role);

Database::iud("INSERT INTO user (username, password, role) VALUES ('$safeUser', '$safeHash', '$safeRole')");

$newId = Database::$connection->insert_id;
logActivity('CREATE', 'user', $newId, "Created user '$username' with role '$role'");

echo json_encode(['success' => true, 'message' => 'User created successfully', 'user_id' => $newId]);
