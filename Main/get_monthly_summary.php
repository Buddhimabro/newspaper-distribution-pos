<?php
/**
 * Monthly Summary Report
 * GET: ?month=YYYY-MM (defaults to current month)
 * Returns: aggregated stock, sales, payments, returns, ledger, dealer & daily breakdowns
 */
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$month = Database::$connection->real_escape_string($month);
$startDate = $month . '-01';
$endDate = date('Y-m-t', strtotime($startDate)); // last day of month

// --- Stock Summary ---
$stockReceived = Database::search("SELECT IFNULL(SUM(quantity_recevied), 0) AS total FROM daily_stock WHERE date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$stockReceivedValue = Database::search("SELECT IFNULL(SUM(quantity_recevied * unit_price), 0) AS total FROM daily_stock WHERE date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$stockAvailable = Database::search("SELECT IFNULL(SUM(CAST(quantity_availalble AS UNSIGNED)), 0) AS total FROM daily_stock WHERE date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$stockDays = Database::search("SELECT COUNT(DISTINCT date) AS c FROM daily_stock WHERE date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['c'];

// --- Sales Summary ---
$totalSales = Database::search("SELECT IFNULL(SUM(total_amount), 0) AS total FROM shop_sales WHERE issued_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$totalSalesQty = Database::search("SELECT IFNULL(SUM(quantity), 0) AS total FROM shop_sales WHERE issued_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$orderCount = Database::search("SELECT COUNT(*) AS c FROM shop_sales WHERE issued_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['c'];

// --- Payments Summary ---
$totalPayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$paymentCount = Database::search("SELECT COUNT(*) AS c FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['c'];
$cashPayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate' AND payment_method = 'Cash'")->fetch_assoc()['total'];
$bankPayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate' AND payment_method = 'Bank Transfer'")->fetch_assoc()['total'];
$chequePayments = Database::search("SELECT IFNULL(SUM(payment_ammount), 0) AS total FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate' AND payment_method = 'Cheque'")->fetch_assoc()['total'];

// --- Returns Summary ---
$totalReturns = Database::search("SELECT IFNULL(SUM(return_value), 0) AS total FROM shop_returns WHERE return_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$totalReturnQty = Database::search("SELECT IFNULL(SUM(return_quantity), 0) AS total FROM shop_returns WHERE return_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$returnCount = Database::search("SELECT COUNT(*) AS c FROM shop_returns WHERE return_date BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['c'];
$refundedReturns = Database::search("SELECT IFNULL(SUM(sr.return_value), 0) AS total FROM shop_returns sr INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id WHERE sr.return_date BETWEEN '$startDate' AND '$endDate' AND rs.status = 'Refunded'")->fetch_assoc()['total'];
$pendingReturns = Database::search("SELECT IFNULL(SUM(sr.return_value), 0) AS total FROM shop_returns sr INNER JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id WHERE sr.return_date BETWEEN '$startDate' AND '$endDate' AND rs.status = 'Pending'")->fetch_assoc()['total'];

// --- Ledger Movements ---
$ledgerDebits = Database::search("SELECT IFNULL(SUM(debit), 0) AS total FROM ledger WHERE DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$ledgerCredits = Database::search("SELECT IFNULL(SUM(credit), 0) AS total FROM ledger WHERE DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
$ledgerEntries = Database::search("SELECT COUNT(*) AS c FROM ledger WHERE DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['c'];

// --- Per-Dealer Breakdown ---
$dealerBreakdown = [];
$rs = Database::search("
    SELECT sn.sub_id, sn.sub_name,
           IFNULL(s.sale_total, 0) AS sale_total, IFNULL(s.sale_orders, 0) AS sale_orders,
           IFNULL(p.pay_total, 0) AS pay_total,
           IFNULL(r.ret_total, 0) AS ret_total
    FROM sub_name sn
    LEFT JOIN (
        SELECT fk_sub_id, SUM(total_amount) AS sale_total, COUNT(*) AS sale_orders FROM shop_sales WHERE issued_date BETWEEN '$startDate' AND '$endDate' GROUP BY fk_sub_id
    ) s ON sn.sub_id = s.fk_sub_id
    LEFT JOIN (
        SELECT sub_id, SUM(payment_ammount) AS pay_total FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate' GROUP BY sub_id
    ) p ON sn.sub_id = p.sub_id
    LEFT JOIN (
        SELECT sub_id, SUM(return_value) AS ret_total FROM shop_returns WHERE return_date BETWEEN '$startDate' AND '$endDate' GROUP BY sub_id
    ) r ON sn.sub_id = r.sub_id
    WHERE sn.deleted_at IS NULL
    HAVING sale_total > 0 OR pay_total > 0 OR ret_total > 0
    ORDER BY sale_total DESC
");
while ($row = $rs->fetch_assoc()) { $dealerBreakdown[] = $row; }

// --- Daily Trend (per-day totals for the month) ---
$dailyTrend = [];
$rs3 = Database::search("
    SELECT d.date,
           IFNULL(ds_agg.stock_rcv, 0) AS stock_received,
           IFNULL(s_agg.sale_total, 0) AS sales,
           IFNULL(p_agg.pay_total, 0) AS payments,
           IFNULL(r_agg.ret_total, 0) AS returns
    FROM (SELECT DISTINCT date FROM daily_stock WHERE date BETWEEN '$startDate' AND '$endDate'
          UNION SELECT DISTINCT issued_date FROM shop_sales WHERE issued_date BETWEEN '$startDate' AND '$endDate'
          UNION SELECT DISTINCT payment_date FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate'
          UNION SELECT DISTINCT return_date FROM shop_returns WHERE return_date BETWEEN '$startDate' AND '$endDate'
         ) d
    LEFT JOIN (
        SELECT date, SUM(quantity_recevied) AS stock_rcv FROM daily_stock WHERE date BETWEEN '$startDate' AND '$endDate' GROUP BY date
    ) ds_agg ON d.date = ds_agg.date
    LEFT JOIN (
        SELECT issued_date, SUM(total_amount) AS sale_total FROM shop_sales WHERE issued_date BETWEEN '$startDate' AND '$endDate' GROUP BY issued_date
    ) s_agg ON d.date = s_agg.issued_date
    LEFT JOIN (
        SELECT payment_date, SUM(payment_ammount) AS pay_total FROM payments WHERE payment_date BETWEEN '$startDate' AND '$endDate' GROUP BY payment_date
    ) p_agg ON d.date = p_agg.payment_date
    LEFT JOIN (
        SELECT return_date, SUM(return_value) AS ret_total FROM shop_returns WHERE return_date BETWEEN '$startDate' AND '$endDate' GROUP BY return_date
    ) r_agg ON d.date = r_agg.return_date
    ORDER BY d.date ASC
");
while ($row = $rs3->fetch_assoc()) { $dailyTrend[] = $row; }

// --- Top Products (by qty sold in month) ---
$topProducts = [];
$rs4 = Database::search("
    SELECT p.product_name,
           SUM(ds.quantity_recevied) AS total_received,
           SUM(ds.quantity_recevied - CAST(ds.quantity_availalble AS UNSIGNED)) AS total_sold,
           SUM(ds.quantity_recevied * ds.unit_price) AS total_cost,
           SUM((ds.quantity_recevied - CAST(ds.quantity_availalble AS UNSIGNED)) * ds.selling_price) AS total_revenue
    FROM daily_stock ds
    INNER JOIN product p ON ds.fk_product_id = p.product_id
    WHERE ds.date BETWEEN '$startDate' AND '$endDate'
    GROUP BY p.product_id, p.product_name
    ORDER BY total_sold DESC
");
while ($row = $rs4->fetch_assoc()) { $topProducts[] = $row; }

echo json_encode([
    'month' => $month,
    'start_date' => $startDate,
    'end_date' => $endDate,
    'stock_days' => intval($stockDays),
    'stock' => [
        'received' => intval($stockReceived),
        'received_value' => floatval($stockReceivedValue),
        'available' => intval($stockAvailable),
        'sold' => intval($stockReceived) - intval($stockAvailable)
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
    'daily_trend' => $dailyTrend,
    'top_products' => $topProducts
]);
