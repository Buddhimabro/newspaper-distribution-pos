<?php
include "../connection.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

$input = json_decode(file_get_contents('php://input'), true);

$sub_id    = intval($input['fk_sub_id'] ?? 0);
$date      = Database::$connection->real_escape_string($input['issued_date'] ?? '');
$totalQty  = intval($input['quantity'] ?? 0);
$total     = floatval($input['total_amount'] ?? 0);
$items     = $input['items'] ?? [];

if (!$sub_id || empty($date) || empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Missing order data']);
    exit;
}

// Check if any stock items belong to a closed day
foreach ($items as $item) {
    $sid = intval($item['fk_daily_stock_id']);
    $cCheck = Database::search("SELECT is_closed FROM daily_stock WHERE daily_stock_id = $sid AND is_closed = 1");
    if ($cCheck->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot create order — one or more stock items belong to a CLOSED day.']);
        exit;
    }
}

// Get next sales_id (no auto_increment on this table)
$nextId = Database::search("SELECT IFNULL(MAX(sales_id),0)+1 AS next_id FROM shop_sales")->fetch_assoc()['next_id'];

// Insert into shop_sales (user_user_id = 1 as default for now)
$invoiceDate = str_replace('-', '', $date);
$invoiceNum  = 'INV-' . $invoiceDate . '-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

Database::iud("INSERT INTO shop_sales (sales_id, invoice_number, fk_sub_id, quantity, total_amount, issued_date, user_user_id) 
               VALUES ($nextId, '$invoiceNum', $sub_id, $totalQty, $total, '$date', 1)");

$salesId = $nextId;

// Insert sales_items and reduce stock
$itemIdx = 1;
foreach ($items as $item) {
    $stockId   = intval($item['fk_daily_stock_id']);
    $qty       = intval($item['quantity']);
    $unitPrice = floatval($item['unit_price']);
    $lineTotal = floatval($item['line_total']);

    $saleItemId = $salesId . '_' . $itemIdx;
    Database::iud("INSERT INTO sales_items (sale_items_id, fk_daily_stock_id, fk_shop_sales_id, quantity, unit_price, line_total) 
                   VALUES ('$saleItemId', $stockId, $salesId, $qty, $unitPrice, $lineTotal)");

    // Reduce available stock
    Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) - $qty WHERE daily_stock_id = $stockId");
    $itemIdx++;
}

// Record in ledger (debit = sale amount for sub-dealer)
$bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $sub_id ORDER BY ledger_id DESC LIMIT 1");
$previousBal = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
$newBal = $previousBal + $total;
Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
               VALUES ($sub_id, 'Sale', $total, 0, $newBal, NOW())");

// Get total payments made by this dealer (since last settlement)
$settleRow = Database::search("SELECT settled_at FROM dealer_settlements WHERE sub_id = $sub_id ORDER BY settlement_id DESC LIMIT 1");
$sinceDate = ($settleRow->num_rows > 0) ? $settleRow->fetch_assoc()['settled_at'] : null;
$dateFilter = $sinceDate ? "AND issued_date > '$sinceDate'" : "";
$dateFilterPay = $sinceDate ? "AND payment_date > '$sinceDate'" : "";
$dateFilterRet = $sinceDate ? "AND sr.return_date > '$sinceDate'" : "";

$totalPaid = floatval(Database::search("SELECT IFNULL(SUM(payment_ammount),0) AS total FROM payments WHERE sub_id = $sub_id $dateFilterPay")->fetch_assoc()['total']);
$totalReturns = floatval(Database::search("SELECT IFNULL(SUM(sr.return_value),0) AS total FROM shop_returns sr INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id WHERE sr.sub_id = $sub_id AND rs.status = 'Refunded' $dateFilterRet")->fetch_assoc()['total']);
$totalPurchases = floatval(Database::search("SELECT IFNULL(SUM(total_amount),0) AS total FROM shop_sales WHERE fk_sub_id = $sub_id $dateFilter")->fetch_assoc()['total']);

logActivity('CREATE', 'sale', $salesId, "Order $invoiceNum for dealer #$sub_id — Rs. $total");

echo json_encode([
    'success' => true, 
    'sales_id' => $salesId,
    'invoice_number' => $invoiceNum,
    'previous_balance' => $previousBal,
    'outstanding_balance' => $newBal,
    'total_purchases' => $totalPurchases,
    'total_payments' => $totalPaid,
    'total_returns' => $totalReturns
]);
