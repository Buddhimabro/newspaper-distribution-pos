<?php
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$sub_id = intval($_GET['sub_id'] ?? 0);

if ($sub_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid sub-dealer']);
    exit;
}

// Dealer info
$dealer = Database::search("SELECT sub_name, owner_name FROM sub_name WHERE sub_id = $sub_id")->fetch_assoc();
if (!$dealer) {
    echo json_encode(['success' => false, 'message' => 'Dealer not found']);
    exit;
}

// Get last settlement date (if any) — only count transactions AFTER this
$settleRow = Database::search("SELECT settled_at FROM dealer_settlements WHERE sub_id = $sub_id ORDER BY settlement_id DESC LIMIT 1");
$sinceDate = ($settleRow->num_rows > 0) ? $settleRow->fetch_assoc()['settled_at'] : null;
$dateFilter = $sinceDate ? "AND issued_date > '$sinceDate'" : "";
$dateFilterPay = $sinceDate ? "AND payment_date > '$sinceDate'" : "";
$dateFilterRet = $sinceDate ? "AND sr.return_date > '$sinceDate'" : "";

// Total purchases (since last settlement)
$totalPurchases = floatval(Database::search("SELECT IFNULL(SUM(total_amount),0) AS total FROM shop_sales WHERE fk_sub_id = $sub_id $dateFilter")->fetch_assoc()['total']);

// Total payments received (since last settlement)
$totalPayments = floatval(Database::search("SELECT IFNULL(SUM(payment_ammount),0) AS total FROM payments WHERE sub_id = $sub_id $dateFilterPay")->fetch_assoc()['total']);

// Total returns value (only Refunded, since last settlement)
$totalReturns = floatval(Database::search("SELECT IFNULL(SUM(sr.return_value),0) AS total 
    FROM shop_returns sr 
    INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
    WHERE sr.sub_id = $sub_id AND rs.status = 'Refunded' $dateFilterRet")->fetch_assoc()['total']);

// Outstanding balance from ledger (running balance — NOT affected by settlement)
$balRow = Database::search("SELECT balance_after FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC LIMIT 1");
$outstandingBalance = ($balRow->num_rows > 0) ? floatval($balRow->fetch_assoc()['balance_after']) : 0;

echo json_encode([
    'success' => true,
    'dealer_name' => $dealer['sub_name'],
    'owner_name' => $dealer['owner_name'],
    'total_purchases' => $totalPurchases,
    'total_payments' => $totalPayments,
    'total_returns' => $totalReturns,
    'outstanding_balance' => $outstandingBalance
]);
