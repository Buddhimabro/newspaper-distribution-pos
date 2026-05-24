<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$id      = intval($_POST['sub_id'] ?? 0);
$name    = Database::$connection->real_escape_string($_POST['sub_name'] ?? '');
$owner   = Database::$connection->real_escape_string($_POST['owner_name'] ?? '');
$mobile  = Database::$connection->real_escape_string($_POST['mobile_number'] ?? '');
$address = Database::$connection->real_escape_string($_POST['address'] ?? '');

if (!$id || empty($name)) { echo json_encode(['success' => false, 'message' => 'Invalid data']); exit; }

Database::iud("UPDATE sub_name SET sub_name='$name', owner_name='$owner', mobile_number='$mobile', address='$address' WHERE sub_id=$id");
logActivity('UPDATE', 'dealer', $id, "Updated dealer: $name");
echo json_encode(['success' => true]);
