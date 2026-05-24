<?php
include "../connection.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

try {
    $stock_id   = intval($_POST['daily_stock_id'] ?? 0);
    $sub_id     = intval($_POST['sub_id'] ?? 0);
    $qty        = intval($_POST['return_quantity'] ?? 0);
    $value      = floatval($_POST['return_value'] ?? 0);
    $date       = Database::$connection->real_escape_string($_POST['return_date'] ?? '');
    $status_id  = intval($_POST['refund_status_id'] ?? 0);

    if (!$stock_id || !$sub_id || !$qty) {
        echo json_encode(['success' => false, 'message' => 'All fields required']);
        exit;
    }

    // Get status name
    $statusRow = Database::search("SELECT status FROM refund_status WHERE refund_status_id = $status_id");
    $statusName = ($statusRow->num_rows > 0) ? $statusRow->fetch_assoc()['status'] : 'Pending';

    // Get next shop_returns_id (not auto_increment)
    $maxRetId = Database::search("SELECT IFNULL(MAX(shop_returns_id),0)+1 AS next_id FROM shop_returns")->fetch_assoc()['next_id'];

    // Determine if stock should be restored: only for same-day returns
    $stockDate = Database::search("SELECT date FROM daily_stock WHERE daily_stock_id = $stock_id")->fetch_assoc()['date'];
    $shouldRestore = ($date === $stockDate) ? 1 : 0;

    Database::iud("INSERT INTO shop_returns (shop_returns_id, daily_stock_id, sub_id, return_quantity, return_value, return_date, refund_status_id, restore_stock) 
                   VALUES ($maxRetId, $stock_id, '$sub_id', '$qty', $value, '$date', $status_id, $shouldRestore)");

    logActivity('CREATE', 'return', $maxRetId, "Return $qty items, Rs. $value, status=$statusName, dealer #$sub_id, restore_stock=$shouldRestore");

    // Only apply stock + ledger effects if status is Refunded
    if ($statusName === 'Refunded') {
        // Only restore stock if same-day return
        if ($shouldRestore) {
            Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) + $qty WHERE daily_stock_id = $stock_id");
        }

        // Record in ledger (credit = return) — always credit regardless of stock restore
        $bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC LIMIT 1");
        $currentBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
        $newBal = $currentBal - $value;
        Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
                       VALUES ($sub_id, 'Return', 0, $value, $newBal, NOW())");
    }
    // Pending or Rejected = no stock/ledger changes yet

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
