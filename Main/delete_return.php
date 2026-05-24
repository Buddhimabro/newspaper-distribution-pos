<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');

try {
Database::setUpConnection();

$id = intval($_POST['shop_returns_id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

// Get return details + current status before deleting
$ret = Database::search("SELECT sr.*, IFNULL(rs.status, 'Pending') AS current_status 
                         FROM shop_returns sr 
                         LEFT JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
                         WHERE sr.shop_returns_id = $id");
if ($ret->num_rows == 0) { echo json_encode(['success' => false, 'message' => 'Return not found']); exit; }
$row = $ret->fetch_assoc();

$stockId = intval($row['daily_stock_id']);
$subId   = $row['sub_id'];
$qty     = intval($row['return_quantity']);
$value   = floatval($row['return_value']);
$status  = $row['current_status'];
$restoreStock = intval($row['restore_stock'] ?? 1);

// Delete the return
Database::iud("DELETE FROM shop_returns WHERE shop_returns_id = $id");

logActivity('DELETE', 'return', $id, "Deleted return: $qty items, Rs. $value, was $status, dealer #$subId");

// Only reverse stock + ledger if the return was Refunded
if ($status === 'Refunded') {
    // Reverse stock (only if it was restored originally)
    if ($restoreStock) {
        Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) - $qty WHERE daily_stock_id = $stockId");
    }

    // Reverse ledger (add back the credit)
    $bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = '$subId' ORDER BY ledger_id DESC LIMIT 1");
    $currentBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
    $newBal = $currentBal + $value;
    Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
                   VALUES ('$subId', 'Return Reversal', $value, 0, $newBal, NOW())");
}
// Pending/Rejected returns: just delete, no financial reversal needed

echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
