<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$id           = intval($_POST['product_id'] ?? 0);
$name         = $_POST['product_name'] ?? '';
$publisher_id = intval($_POST['fk_publisher_id'] ?? 0);

if (empty($id) || empty($name) || empty($publisher_id)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

$name = Database::$connection->real_escape_string($name);

Database::iud("UPDATE product SET product_name='$name', fk_publisher_id=$publisher_id WHERE product_id=$id");
logActivity('UPDATE', 'product', $id, "Updated product: $name");
echo json_encode(['success' => true]);
