<?php
session_start();
include "../connection.php";
include "role_helper.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

requireRole('admin');

$rs = Database::search("SELECT user_id, username, role FROM user ORDER BY user_id");
$users = [];
while ($u = $rs->fetch_assoc()) {
    $users[] = $u;
}
echo json_encode(['success' => true, 'users' => $users]);
