<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$name    = Database::$connection->real_escape_string($_POST['sub_name'] ?? '');
$owner   = Database::$connection->real_escape_string($_POST['owner_name'] ?? '');
$mobile  = Database::$connection->real_escape_string($_POST['mobile_number'] ?? '');
$address = Database::$connection->real_escape_string($_POST['address'] ?? '');

if (empty($name) || empty($owner)) {
    echo json_encode(['success' => false, 'message' => 'Name and owner are required']);
    exit;
}

Database::iud("INSERT INTO sub_name (sub_name, owner_name, mobile_number, address) VALUES ('$name', '$owner', '$mobile', '$address')");
logActivity('CREATE', 'dealer', Database::$connection->insert_id, "Added dealer: $name ($owner)");
echo json_encode(['success' => true]);
