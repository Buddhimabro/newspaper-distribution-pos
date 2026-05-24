<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');

try {
    $id = intval($_POST['publisher_id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid publisher']);
        exit;
    }

    // Check if publisher is in use by any product
    $check = Database::search("SELECT product_id FROM product WHERE fk_publisher_id = $id LIMIT 1");
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — publisher is linked to products']);
        exit;
    }

    Database::iud("UPDATE publisher SET deleted_at = NOW() WHERE publisher_id = $id");
    logActivity('DELETE', 'publisher', $id, "Soft-deleted publisher #$id");
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
