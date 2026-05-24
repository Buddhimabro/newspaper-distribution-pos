<?php
session_start();
include "../connection.php";
include "activity_log_helper.php";
Database::setUpConnection();

$username = $_SESSION['username'] ?? 'unknown';
$userId = $_SESSION['user_id'] ?? null;
logActivity('LOGOUT', 'user', $userId, "User '$username' logged out");

session_unset();
session_destroy();
header('Location: ../index.php');
exit;
