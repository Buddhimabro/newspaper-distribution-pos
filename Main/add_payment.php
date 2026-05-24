<?php
include "../connection.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

$sub_id    = intval($_POST['sub_id'] ?? 0);
$method    = Database::$connection->real_escape_string($_POST['payment_method'] ?? '');
$ref       = Database::$connection->real_escape_string($_POST['reference_number'] ?? '');
$amount    = floatval($_POST['payment_ammount'] ?? 0);
$date      = Database::$connection->real_escape_string($_POST['payment_date'] ?? '');

if (!$sub_id || !$amount || empty($method)) {
    echo json_encode(['success' => false, 'message' => 'All fields required']);
    exit;
}

Database::iud("INSERT INTO payments (sub_id, payment_method, reference_number, payment_date, payment_ammount) 
               VALUES ($sub_id, '$method', '$ref', '$date', $amount)");

logActivity('CREATE', 'payment', Database::$connection->insert_id, "Payment Rs. $amount from dealer #$sub_id via $method");

// Record in ledger (credit = payment received)
$bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC LIMIT 1");
$previousBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
$newBal = $previousBal - $amount;
Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
               VALUES ($sub_id, 'Payment', 0, $amount, $newBal, NOW())");

// Return balance details
$totalPurchases = floatval(Database::search("SELECT IFNULL(SUM(total_amount),0) AS total FROM shop_sales WHERE fk_sub_id = $sub_id")->fetch_assoc()['total']);
$totalPaid = floatval(Database::search("SELECT IFNULL(SUM(payment_ammount),0) AS total FROM payments WHERE sub_id = $sub_id")->fetch_assoc()['total']);
$totalReturns = floatval(Database::search("SELECT IFNULL(SUM(sr.return_value),0) AS total FROM shop_returns sr INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id WHERE sr.sub_id = $sub_id AND rs.status = 'Refunded'")->fetch_assoc()['total']);

echo json_encode([
    'success' => true,
    'previous_balance' => $previousBal,
    'outstanding_balance' => $newBal,
    'total_purchases' => $totalPurchases,
    'total_payments' => $totalPaid,
    'total_returns' => $totalReturns
]);
