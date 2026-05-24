<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');

try {
    $id = intval($_POST['daily_stock_id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

    // Check if stock day is closed
    $closedCheck = Database::search("SELECT is_closed FROM daily_stock WHERE daily_stock_id = $id AND is_closed = 1");
    if ($closedCheck->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Stock day is CLOSED. Cannot delete.']);
        exit;
    }

    // Check if stock is linked to sales items
    $check1 = Database::search("SELECT sale_items_id FROM sales_items WHERE fk_daily_stock_id = $id LIMIT 1");
    if ($check1->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — stock has linked sales']);
        exit;
    }

    // Check if stock is linked to returns
    $check2 = Database::search("SELECT shop_returns_id FROM shop_returns WHERE daily_stock_id = $id LIMIT 1");
    if ($check2->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete — stock has linked returns']);
        exit;
    }

    Database::iud("DELETE FROM daily_stock WHERE daily_stock_id = $id");
    logActivity('DELETE', 'stock', $id, "Deleted stock record #$id");
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
