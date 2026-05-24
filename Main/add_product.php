<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$name         = $_POST['product_name'] ?? '';
$publisher_id = $_POST['fk_publisher_id'] ?? 0;

if (empty($name) || empty($publisher_id)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

$name         = Database::$connection->real_escape_string($name);
$publisher_id = intval($publisher_id);

Database::iud("INSERT INTO product (product_name, fk_publisher_id) VALUES ('$name', $publisher_id)");
logActivity('CREATE', 'product', Database::$connection->insert_id, "Added product: $name");
echo json_encode(['success' => true]);
