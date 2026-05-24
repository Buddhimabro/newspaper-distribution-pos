<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$name = trim($_POST['publisher_name'] ?? '');

if ($name === '') {
    echo json_encode(['success' => false, 'message' => 'Publisher name is required']);
    exit;
}

// Check for duplicates
$check = Database::search("SELECT publisher_id FROM publisher WHERE publisher_name = '$name'");
if ($check->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Publisher already exists']);
    exit;
}

Database::iud("INSERT INTO publisher (publisher_name) VALUES ('$name')");
logActivity('CREATE', 'publisher', Database::$connection->insert_id, "Added publisher: $name");
echo json_encode(['success' => true]);
