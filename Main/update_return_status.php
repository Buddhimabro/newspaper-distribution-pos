<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

try {
    $id = intval($_POST['shop_returns_id'] ?? 0);
    $newStatusId = intval($_POST['refund_status_id'] ?? 0);

    if (!$id || !$newStatusId) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID or status']);
        exit;
    }

    // Get return details + current status name
    $ret = Database::search("SELECT sr.*, IFNULL(rs.status, 'Pending') AS current_status 
                             FROM shop_returns sr 
                             LEFT JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
                             WHERE sr.shop_returns_id = $id");
    if ($ret->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Return not found']);
        exit;
    }
    $row = $ret->fetch_assoc();
    $oldStatus = $row['current_status'];
    $stockId = intval($row['daily_stock_id']);
    $subId = intval($row['sub_id']);
    $qty = intval($row['return_quantity']);
    $value = floatval($row['return_value']);
    $restoreStock = intval($row['restore_stock'] ?? 1);

    // Get new status name
    $sCheck = Database::search("SELECT status FROM refund_status WHERE refund_status_id = $newStatusId");
    if ($sCheck->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    $newStatus = $sCheck->fetch_assoc()['status'];

    // Skip if no change
    if ($oldStatus === $newStatus) {
        echo json_encode(['success' => true, 'new_status' => $newStatus]);
        exit;
    }

    // --- APPLY EFFECTS BASED ON TRANSITION ---

    if ($newStatus === 'Refunded' && $oldStatus !== 'Refunded') {
        // Becoming Refunded: restore stock (only if same-day) + credit ledger
        if ($restoreStock) {
            Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) + $qty WHERE daily_stock_id = $stockId");
        }

        $bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $subId ORDER BY ledger_id DESC LIMIT 1");
        $currentBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
        $newBal = $currentBal - $value;
        Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
                       VALUES ($subId, 'Return', 0, $value, $newBal, NOW())");

    } elseif ($oldStatus === 'Refunded' && $newStatus !== 'Refunded') {
        // Was Refunded, now changed to Pending/Rejected: reverse stock (only if it was restored) + debit ledger
        if ($restoreStock) {
            Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) - $qty WHERE daily_stock_id = $stockId");
        }

        $bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $subId ORDER BY ledger_id DESC LIMIT 1");
        $currentBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
        $newBal = $currentBal + $value;
        Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
                       VALUES ($subId, 'Return Reversal', $value, 0, $newBal, NOW())");
    }
    // Pending ↔ Rejected: no financial effect

    // Update the status
    Database::iud("UPDATE shop_returns SET refund_status_id = $newStatusId WHERE shop_returns_id = $id");

    logActivity('UPDATE', 'return_status', $id, "Changed return #$id from $oldStatus to $newStatus");

    echo json_encode(['success' => true, 'new_status' => $newStatus]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
