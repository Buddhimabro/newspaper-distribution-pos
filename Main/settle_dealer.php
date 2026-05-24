<?php
/**
 * Settle (renew) a dealer's account
 * POST: sub_id, note (optional)
 * 
 * Records current totals as a settlement snapshot, then future queries
 * only count transactions AFTER this settlement date.
 * The outstanding balance (ledger) is NOT affected — it carries forward.
 */
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');

header('Content-Type: application/json');
Database::setUpConnection();

$data = json_decode(file_get_contents('php://input'), true);
$sub_id = intval($data['sub_id'] ?? 0);
$note = Database::$connection->real_escape_string(trim($data['note'] ?? ''));

if ($sub_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid sub-dealer']);
    exit;
}

// Get current totals (lifetime, no filter)
$totalPurchases = floatval(Database::search("SELECT IFNULL(SUM(total_amount),0) AS total FROM shop_sales WHERE fk_sub_id = $sub_id")->fetch_assoc()['total']);
$totalPayments = floatval(Database::search("SELECT IFNULL(SUM(payment_ammount),0) AS total FROM payments WHERE sub_id = $sub_id")->fetch_assoc()['total']);
$totalReturns = floatval(Database::search("SELECT IFNULL(SUM(sr.return_value),0) AS total 
    FROM shop_returns sr 
    INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
    WHERE sr.sub_id = $sub_id AND rs.status = 'Refunded'")->fetch_assoc()['total']);

// Outstanding balance from ledger
$balRow = Database::search("SELECT balance_after FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC LIMIT 1");
$balance = ($balRow->num_rows > 0) ? floatval($balRow->fetch_assoc()['balance_after']) : 0;

$settledBy = Database::$connection->real_escape_string($_SESSION['username'] ?? 'system');

// Insert settlement record
Database::iud("INSERT INTO dealer_settlements (sub_id, settled_at, settled_by, total_purchases, total_payments, total_returns, balance_carried, note)
               VALUES ($sub_id, NOW(), '$settledBy', $totalPurchases, $totalPayments, $totalReturns, $balance, " . ($note ? "'$note'" : "NULL") . ")");

logActivity('UPDATE', 'settlement', $sub_id, "Account settled — Purchases: Rs.$totalPurchases, Paid: Rs.$totalPayments, Returns: Rs.$totalReturns, Balance carried: Rs.$balance");

echo json_encode([
    'success' => true,
    'message' => 'Account settled successfully. Totals have been renewed.',
    'settlement' => [
        'total_purchases' => $totalPurchases,
        'total_payments' => $totalPayments,
        'total_returns' => $totalReturns,
        'balance_carried' => $balance
    ]
]);
