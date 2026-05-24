<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');

try {
Database::setUpConnection();

$id = intval($_POST['payment_id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

// Get payment details before deleting
$pay = Database::search("SELECT sub_id, payment_ammount FROM payments WHERE payment_id = $id");
if ($pay->num_rows == 0) { echo json_encode(['success' => false, 'message' => 'Payment not found']); exit; }
$row = $pay->fetch_assoc();

$subId  = intval($row['sub_id']);
$amount = floatval($row['payment_ammount']);

// Delete the payment
Database::iud("DELETE FROM payments WHERE payment_id = $id");

logActivity('DELETE', 'payment', $id, "Deleted payment Rs. $amount from dealer #$subId");

// Reverse ledger (add back the amount as debit since payment was a credit)
$bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $subId ORDER BY ledger_id DESC LIMIT 1");
$currentBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
$newBal = $currentBal + $amount;
Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
               VALUES ($subId, 'Payment Reversal', $amount, 0, $newBal, NOW())");

echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
