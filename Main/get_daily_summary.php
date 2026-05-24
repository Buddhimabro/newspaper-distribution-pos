<?php
/**
 * Daily Reconciliation Report
 * GET: ?date=YYYY-MM-DD (defaults to today)
 * Returns: stock received, sold, returned, cash collected, ledger movements
 */
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$date = Database::$connection->real_escape_string($date);

// --- Stock Summary ---
$stockReceived = Database::search("SELECT IFNULL(SUM(quantity_recevied), 0) AS total FROM daily_stock WHERE date = '$date'")->fetch_assoc()['total'];
$stockReceivedValue = Database::search("SELECT IFNULL(SUM(quantity_recevied * unit_price), 0) AS total FROM daily_stock WHERE date = '$date'")->fetch_assoc()['total'];
$stockAvailable = Database::search("SELECT IFNULL(SUM(CAST(quantity_availalble AS UNSIGNED)), 0) AS total FROM daily_stock WHERE date = '$date'")->fetch_assoc()['total'];
$stockIsClosed = Database::search("SELECT is_closed FROM daily_stock WHERE date = '$date' AND is_closed = 1 LIMIT 1")->num_rows > 0;

// --- Sales Summary ---
$totalSales = Database::search("SELECT IFNULL(SUM(total_amount), 0) AS total FROM shop_sales WHERE issued_date = '$date'")->fetch_assoc()['total'];
$totalSalesQty = Database::search("SELECT IFNULL(SUM(quantity), 0) AS total FROM shop_sales WHERE issued_date = '$date'")->fetch_assoc()['total'];
$orderCount = Database::search("SELECT COUNT(*) AS c FROM shop_sales WHERE issued_date = '$date'")->fetch_assoc()['c'];

// --- Payments Summary ---
$totalPayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date = '$date'")->fetch_assoc()['total'];
$paymentCount = Database::search("SELECT COUNT(*) AS c FROM payments WHERE payment_date = '$date'")->fetch_assoc()['c'];
$cashPayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date = '$date' AND payment_method = 'Cash'")->fetch_assoc()['total'];
$bankPayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date = '$date' AND payment_method = 'Bank Transfer'")->fetch_assoc()['total'];
$chequePayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date = '$date' AND payment_method = 'Cheque'")->fetch_assoc()['total'];

// --- Returns Summary ---
$totalReturns = Database::search("SELECT IFNULL(SUM(return_value), 0) AS total FROM shop_returns WHERE return_date = '$date'")->fetch_assoc()['total'];
$totalReturnQty = Database::search("SELECT IFNULL(SUM(return_quantity), 0) AS total FROM shop_returns WHERE return_date = '$date'")->fetch_assoc()['total'];
$returnCount = Database::search("SELECT COUNT(*) AS c FROM shop_returns WHERE return_date = '$date'")->fetch_assoc()['c'];
$refundedReturns = Database::search("SELECT IFNULL(SUM(sr.return_value), 0) AS total FROM shop_returns sr INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id WHERE sr.return_date = '$date' AND rs.status = 'Refunded'")->fetch_assoc()['total'];
$pendingReturns = Database::search("SELECT IFNULL(SUM(sr.return_value), 0) AS total FROM shop_returns sr INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id WHERE sr.return_date = '$date' AND rs.status = 'Pending'")->fetch_assoc()['total'];

// --- Ledger Movements ---
$ledgerDebits = Database::search("SELECT IFNULL(SUM(debit), 0) AS total FROM ledger WHERE DATE(created_at) = '$date'")->fetch_assoc()['total'];
$ledgerCredits = Database::search("SELECT IFNULL(SUM(credit), 0) AS total FROM ledger WHERE DATE(created_at) = '$date'")->fetch_assoc()['total'];
$ledgerEntries = Database::search("SELECT COUNT(*) AS c FROM ledger WHERE DATE(created_at) = '$date'")->fetch_assoc()['c'];

// --- Per-Dealer Breakdown ---
$dealerBreakdown = [];
$rs = Database::search("
    SELECT sn.sub_id, sn.sub_name,
           IFNULL(s.sale_total, 0) AS sale_total, IFNULL(s.sale_orders, 0) AS sale_orders,
           IFNULL(p.pay_total, 0) AS pay_total,
           IFNULL(r.ret_total, 0) AS ret_total
    FROM sub_name sn
    LEFT JOIN (
        SELECT fk_sub_id, SUM(total_amount) AS sale_total, COUNT(*) AS sale_orders FROM shop_sales WHERE issued_date = '$date' GROUP BY fk_sub_id
    ) s ON sn.sub_id = s.fk_sub_id
    LEFT JOIN (
        SELECT sub_id, SUM(payment_ammount) AS pay_total FROM payments WHERE payment_date = '$date' GROUP BY sub_id
    ) p ON sn.sub_id = p.sub_id
    LEFT JOIN (
        SELECT sub_id, SUM(return_value) AS ret_total FROM shop_returns WHERE return_date = '$date' GROUP BY sub_id
    ) r ON sn.sub_id = r.sub_id
    WHERE sn.deleted_at IS NULL
    HAVING sale_total > 0 OR pay_total > 0 OR ret_total > 0
    ORDER BY sale_total DESC
");
while ($row = $rs->fetch_assoc()) { $dealerBreakdown[] = $row; }

// --- Stock Item Breakdown ---
$stockBreakdown = [];
$rs2 = Database::search("
    SELECT ds.daily_stock_id, p.product_name, ds.quantity_recevied, 
           CAST(ds.quantity_availalble AS UNSIGNED) AS quantity_available,
           ds.unit_price, ds.selling_price,
           (ds.quantity_recevied - CAST(ds.quantity_availalble AS UNSIGNED)) AS qty_sold,
           ds.is_closed
    FROM daily_stock ds
    INNER JOIN product p ON ds.fk_product_id = p.product_id
    WHERE ds.date = '$date'
    ORDER BY p.product_name ASC
");
while ($row = $rs2->fetch_assoc()) { $stockBreakdown[] = $row; }

echo json_encode([
    'date' => $date,
    'stock' => [
        'received' => intval($stockReceived),
        'received_value' => floatval($stockReceivedValue),
        'available' => intval($stockAvailable),
        'sold' => intval($stockReceived) - intval($stockAvailable),
        'is_closed' => $stockIsClosed
    ],
    'sales' => [
        'total' => floatval($totalSales),
        'qty' => intval($totalSalesQty),
        'orders' => intval($orderCount)
    ],
    'payments' => [
        'total' => floatval($totalPayments),
        'count' => intval($paymentCount),
        'cash' => floatval($cashPayments),
        'bank' => floatval($bankPayments),
        'cheque' => floatval($chequePayments)
    ],
    'returns' => [
        'total' => floatval($totalReturns),
        'qty' => intval($totalReturnQty),
        'count' => intval($returnCount),
        'refunded' => floatval($refundedReturns),
        'pending' => floatval($pendingReturns)
    ],
    'ledger' => [
        'debits' => floatval($ledgerDebits),
        'credits' => floatval($ledgerCredits),
        'entries' => intval($ledgerEntries),
        'net' => floatval($ledgerDebits) - floatval($ledgerCredits)
    ],
    'dealer_breakdown' => $dealerBreakdown,
    'stock_breakdown' => $stockBreakdown
]);
