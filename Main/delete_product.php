<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');

try {
    $id = intval($_POST['product_id'] ?? 0);

    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }

    // Check if product is linked to daily_stock
    $check = Database::search("SELECT daily_stock_id FROM daily_stock WHERE fk_product_id = $id LIMIT 1");
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — product has stock records linked to it']);
        exit;
    }

    Database::iud("UPDATE product SET deleted_at = NOW() WHERE product_id = $id");
    logActivity('DELETE', 'product', $id, "Soft-deleted product #$id");
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
