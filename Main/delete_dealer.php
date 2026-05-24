<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');

try {
    $id = intval($_POST['sub_id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

    // Check if dealer is linked to sales
    $c1 = Database::search("SELECT sales_id FROM shop_sales WHERE fk_sub_id = $id LIMIT 1");
    if ($c1->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — dealer has sales records']);
        exit;
    }

    // Check if dealer is linked to payments
    $c2 = Database::search("SELECT payment_id FROM payments WHERE sub_id = $id LIMIT 1");
    if ($c2->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — dealer has payment records']);
        exit;
    }

    // Check if dealer is linked to returns
    $c3 = Database::search("SELECT shop_returns_id FROM shop_returns WHERE sub_id = $id LIMIT 1");
    if ($c3->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — dealer has return records']);
        exit;
    }

    Database::iud("UPDATE sub_name SET deleted_at = NOW() WHERE sub_id = $id");
    logActivity('DELETE', 'dealer', $id, "Soft-deleted dealer #$id");
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
