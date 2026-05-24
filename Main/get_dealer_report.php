<?php
include "../connection.php";
header('Content-Type: application/json');

$sub_id = intval($_GET['sub_id'] ?? 0);

if ($sub_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid sub-dealer']);
    exit;
}

// --- Dealer info ---
$dealer = Database::search("SELECT * FROM sub_name WHERE sub_id = $sub_id")->fetch_assoc();
if (!$dealer) {
    echo json_encode(['success' => false, 'message' => 'Sub-dealer not found']);
    exit;
}

// --- Summary totals (since last settlement) ---
$settleRow = Database::search("SELECT settlement_id, settled_at, settled_by, balance_carried FROM dealer_settlements WHERE sub_id = $sub_id ORDER BY settlement_id DESC LIMIT 1");
$lastSettlement = null;
$sinceDate = null;
if ($settleRow->num_rows > 0) {
    $lastSettlement = $settleRow->fetch_assoc();
    $sinceDate = $lastSettlement['settled_at'];
}
$dateFilter = $sinceDate ? "AND issued_date > '$sinceDate'" : "";
$dateFilterPay = $sinceDate ? "AND payment_date > '$sinceDate'" : "";
$dateFilterRet = $sinceDate ? "AND sr.return_date > '$sinceDate'" : "";

$totalPurchases = Database::search("SELECT IFNULL(SUM(total_amount),0) AS total FROM shop_sales WHERE fk_sub_id = $sub_id $dateFilter")->fetch_assoc()['total'];
$totalPayments  = Database::search("SELECT IFNULL(SUM(payment_ammount),0) AS total FROM payments WHERE sub_id = $sub_id $dateFilterPay")->fetch_assoc()['total'];
$totalReturns   = Database::search("SELECT IFNULL(SUM(sr.return_value),0) AS total 
    FROM shop_returns sr 
    INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
    WHERE sr.sub_id = $sub_id AND rs.status = 'Refunded' $dateFilterRet")->fetch_assoc()['total'];
$balance        = Database::search("SELECT IFNULL((SELECT balance_after FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC LIMIT 1), 0) AS balance")->fetch_assoc()['balance'];

// --- Purchases by day ---
$rs1 = Database::search("SELECT issued_date, COUNT(*) AS order_count, SUM(quantity) AS total_qty, SUM(total_amount) AS day_total 
                          FROM shop_sales WHERE fk_sub_id = $sub_id 
                          GROUP BY issued_date ORDER BY issued_date DESC");
$purchasesByDay = [];
while ($row = $rs1->fetch_assoc()) { $purchasesByDay[] = $row; }

// --- Payment history ---
$rs2 = Database::search("SELECT payment_id, payment_method, reference_number, payment_ammount, payment_date 
                          FROM payments WHERE sub_id = $sub_id ORDER BY payment_date DESC, payment_id DESC");
$payments = [];
while ($row = $rs2->fetch_assoc()) { $payments[] = $row; }

// --- Returns history ---
$rs3 = Database::search("SELECT sr.shop_returns_id, sr.return_date, sr.return_quantity, sr.return_value, 
                          p.product_name, IFNULL(rs.status, 'Pending') AS status 
                          FROM shop_returns sr 
                          INNER JOIN daily_stock ds ON sr.daily_stock_id = ds.daily_stock_id 
                          INNER JOIN product p ON ds.fk_product_id = p.product_id 
                          LEFT JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
                          WHERE sr.sub_id = $sub_id ORDER BY sr.return_date DESC");
$returns = [];
while ($row = $rs3->fetch_assoc()) { $returns[] = $row; }

// --- Full ledger ---
$rs4 = Database::search("SELECT ledger_id, transaction_type, debit, credit, balance_after, created_at 
                          FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC");
$ledger = [];
while ($row = $rs4->fetch_assoc()) { $ledger[] = $row; }

// --- Settlement history ---
$rs5 = Database::search("SELECT settlement_id, settled_at, settled_by, total_purchases, total_payments, total_returns, balance_carried, note
                          FROM dealer_settlements WHERE sub_id = $sub_id ORDER BY settlement_id DESC");
$settlements = [];
while ($row = $rs5->fetch_assoc()) { $settlements[] = $row; }

echo json_encode([
    'success' => true,
    'dealer' => $dealer,
    'summary' => [
        'total_purchases' => $totalPurchases,
        'total_payments'  => $totalPayments,
        'total_returns'   => $totalReturns,
        'balance'         => $balance
    ],
    'last_settlement'   => $lastSettlement,
    'purchases_by_day'  => $purchasesByDay,
    'payments'          => $payments,
    'returns'           => $returns,
    'ledger'            => $ledger,
    'settlements'       => $settlements
]);
