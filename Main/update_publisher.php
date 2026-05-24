<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$id   = intval($_POST['publisher_id'] ?? 0);
$name = trim($_POST['publisher_name'] ?? '');

if ($id <= 0 || $name === '') {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

// Check for duplicate name (excluding self)
$check = Database::search("SELECT publisher_id FROM publisher WHERE publisher_name = '$name' AND publisher_id != $id");
if ($check->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Publisher name already exists']);
    exit;
}

Database::iud("UPDATE publisher SET publisher_name = '$name' WHERE publisher_id = $id");
logActivity('UPDATE', 'publisher', $id, "Updated publisher: $name");
echo json_encode(['success' => true]);
