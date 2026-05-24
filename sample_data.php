<?php
/**
 * Sample Data Seeder — Sri Lankan Newspaper Distribution Business
 * Run once: http://localhost/pos/sample_data.php
 */
include "connection.php";
Database::setUpConnection();

echo "<h2>🗞️ Seeding Sample Data — SL Newspaper POS</h2><pre>";

// Helper: insert a ledger entry (avoids MySQL same-table subquery error)
function addLedger($subId, $type, $debit, $credit, $createdAt) {
    $bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $subId ORDER BY ledger_id DESC LIMIT 1");
    $current = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
    $newBal = $current + $debit - $credit;
    Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
                   VALUES ($subId, '$type', $debit, $credit, $newBal, '$createdAt')");
}

// ========================================
// 1. PUBLISHERS (Sri Lankan newspaper publishers)
// ========================================
$publishers = [
    'Lakehouse (ANCL)',
    'Upali Newspapers',
    'Wijeya Newspapers',
    'Express Newspapers',
    'Rivira Media',
    'Dinamina Press',
    'Thinakaran Press',
    'Sumathi Publications'
];

foreach ($publishers as $p) {
    $check = Database::search("SELECT publisher_id FROM publisher WHERE publisher_name = '$p'");
    if ($check->num_rows == 0) {
        Database::iud("INSERT INTO publisher (publisher_name) VALUES ('$p')");
        echo "✅ Publisher: $p\n";
    } else {
        echo "⏭️ Publisher exists: $p\n";
    }
}

// Get publisher IDs
$pubMap = [];
$rs = Database::search("SELECT publisher_id, publisher_name FROM publisher");
while ($r = $rs->fetch_assoc()) { $pubMap[$r['publisher_name']] = $r['publisher_id']; }

// ========================================
// 2. PRODUCTS (Sri Lankan newspapers & magazines)
// ========================================
$products = [
    // [product_name, publisher_name]
    ['Daily News', 'Lakehouse (ANCL)'],
    ['Sunday Observer', 'Lakehouse (ANCL)'],
    ['Dinamina', 'Lakehouse (ANCL)'],
    ['Silumina', 'Lakehouse (ANCL)'],
    ['Thinakaran', 'Thinakaran Press'],
    ['The Island', 'Upali Newspapers'],
    ['Divaina', 'Upali Newspapers'],
    ['Sunday Island', 'Upali Newspapers'],
    ['Lankadeepa', 'Wijeya Newspapers'],
    ['Sunday Lankadeepa', 'Wijeya Newspapers'],
    ['Daily Mirror', 'Wijeya Newspapers'],
    ['Sunday Times', 'Wijeya Newspapers'],
    ['Mawbima', 'Rivira Media'],
    ['Rivira', 'Rivira Media'],
    ['Sunday Rivira', 'Rivira Media'],
    ['Ceylon Today', 'Express Newspapers'],
    ['Lakbima', 'Express Newspapers'],
    ['Navaliya', 'Sumathi Publications'],
    ['Sathi Aga', 'Sumathi Publications'],
    ['Vanitha Viththi', 'Sumathi Publications'],
];

foreach ($products as $prod) {
    $name = $prod[0];
    $pubId = $pubMap[$prod[1]] ?? 1;
    $check = Database::search("SELECT product_id FROM product WHERE product_name = '$name'");
    if ($check->num_rows == 0) {
        Database::iud("INSERT INTO product (product_name, fk_publisher_id) VALUES ('$name', $pubId)");
        echo "✅ Product: $name\n";
    } else {
        echo "⏭️ Product exists: $name\n";
    }
}

// Get product IDs
$prodMap = [];
$rs = Database::search("SELECT product_id, product_name FROM product");
while ($r = $rs->fetch_assoc()) { $prodMap[$r['product_name']] = $r['product_id']; }

// ========================================
// 3. REFUND STATUS (lookup table)
// ========================================
$statuses = [1 => 'Pending', 2 => 'Refunded', 3 => 'Rejected'];
foreach ($statuses as $id => $st) {
    $check = Database::search("SELECT refund_status_id FROM refund_status WHERE refund_status_id = $id");
    if ($check->num_rows == 0) {
        Database::iud("INSERT INTO refund_status (refund_status_id, status) VALUES ($id, '$st')");
        echo "✅ Refund Status: $st\n";
    } else {
        echo "⏭️ Status exists: $st\n";
    }
}

// ========================================
// 4a. DEFAULT USER (needed for shop_sales FK)
// ========================================
$check = Database::search("SELECT user_id FROM user WHERE user_id = 1");
if ($check->num_rows == 0) {
    Database::iud("INSERT INTO user (username, password) VALUES ('admin', 'admin123')");
    echo "✅ Default user created (admin)\n";
} else {
    echo "⏭️ Default user exists\n";
}

// ========================================
// 4. SUB-DEALERS (newspaper shops around Sri Lanka)
// ========================================
$dealers = [
    ['Perera News Agency', 'Kamal Perera', '0771234567', 'No. 45, Galle Road, Colombo 03'],
    ['Silva Bookshop', 'Nimal Silva', '0769876543', 'No. 12, Main Street, Kandy'],
    ['Fernando Papers', 'Sunil Fernando', '0712345678', 'No. 78, Negombo Road, Wattala'],
    ['Jayasinghe News', 'Ruwan Jayasinghe', '0753456789', 'No. 23, Station Road, Gampaha'],
    ['Bandara Stores', 'Chaminda Bandara', '0784567890', 'No. 5, Kurunegala Road, Dambulla'],
    ['Wickrama Agency', 'Asanka Wickrama', '0725678901', 'No. 99, Matara Road, Galle'],
    ['Rathnayake Papers', 'Dinesh Rathnayake', '0766789012', 'No. 33, Colombo Road, Kurunegala'],
    ['De Zoysa News', 'Lasith De Zoysa', '0747890123', 'No. 15, Kandy Road, Matale'],
];

foreach ($dealers as $d) {
    $check = Database::search("SELECT sub_id FROM sub_name WHERE sub_name = '{$d[0]}'");
    if ($check->num_rows == 0) {
        Database::iud("INSERT INTO sub_name (sub_name, owner_name, mobile_number, address) 
                       VALUES ('{$d[0]}', '{$d[1]}', '{$d[2]}', '{$d[3]}')");
        echo "✅ Dealer: {$d[0]}\n";
    } else {
        echo "⏭️ Dealer exists: {$d[0]}\n";
    }
}

// Get dealer IDs
$dealerMap = [];
$rs = Database::search("SELECT sub_id, sub_name FROM sub_name");
while ($r = $rs->fetch_assoc()) { $dealerMap[$r['sub_name']] = $r['sub_id']; }

// ========================================
// 5. DAILY STOCK (last 7 days of newspaper deliveries)
// ========================================
echo "\n--- Daily Stock ---\n";

$stockData = [
    // [product_name, days_ago, qty_received, unit_price, selling_price]
    ['Daily News',           0, 150, 40.00, 50.00],
    ['Daily News',           1, 150, 40.00, 50.00],
    ['Daily News',           2, 150, 40.00, 50.00],
    ['Daily Mirror',         0, 120, 45.00, 60.00],
    ['Daily Mirror',         1, 120, 45.00, 60.00],
    ['Daily Mirror',         2, 120, 45.00, 60.00],
    ['Lankadeepa',           0, 200, 35.00, 50.00],
    ['Lankadeepa',           1, 200, 35.00, 50.00],
    ['Lankadeepa',           2, 200, 35.00, 50.00],
    ['The Island',           0, 100, 45.00, 60.00],
    ['The Island',           1, 100, 45.00, 60.00],
    ['Divaina',              0, 180, 30.00, 45.00],
    ['Divaina',              1, 180, 30.00, 45.00],
    ['Mawbima',              0, 130, 35.00, 50.00],
    ['Mawbima',              1, 130, 35.00, 50.00],
    ['Rivira',               0, 110, 30.00, 45.00],
    ['Dinamina',             0, 140, 30.00, 40.00],
    ['Dinamina',             1, 140, 30.00, 40.00],
    ['Ceylon Today',         0,  80, 50.00, 70.00],
    ['Lakbima',              0, 100, 35.00, 50.00],
    ['Thinakaran',           0,  90, 35.00, 50.00],
    // Sunday papers (for recent Sunday)
    ['Sunday Observer',      3, 200, 60.00, 80.00],
    ['Sunday Lankadeepa',    3, 250, 50.00, 70.00],
    ['Sunday Times',         3, 180, 70.00, 100.00],
    ['Sunday Island',        3, 120, 60.00, 80.00],
    ['Silumina',             3, 200, 45.00, 65.00],
    ['Sunday Rivira',        3, 150, 45.00, 65.00],
    // Magazines (weekly)
    ['Navaliya',             2, 100, 80.00, 120.00],
    ['Sathi Aga',            2,  80, 60.00, 100.00],
    ['Vanitha Viththi',      2,  70, 70.00, 110.00],
];

$stockIds = []; // track inserted stock IDs by product+days_ago

foreach ($stockData as $s) {
    $pid  = $prodMap[$s[0]] ?? null;
    if (!$pid) { echo "⚠️ Product not found: {$s[0]}\n"; continue; }
    $date = date('Y-m-d', strtotime("-{$s[1]} days"));
    $qty  = $s[2];
    $unit = $s[3];
    $sell = $s[4];

    // Check if stock already exists for this product+date
    $check = Database::search("SELECT daily_stock_id FROM daily_stock WHERE fk_product_id = $pid AND date = '$date'");
    if ($check->num_rows == 0) {
        Database::iud("INSERT INTO daily_stock (date, fk_product_id, quantity_recevied, unit_price, selling_price, quantity_availalble) 
                       VALUES ('$date', $pid, $qty, $unit, $sell, '$qty')");
        $id = Database::$connection->insert_id;
        $stockIds[$s[0] . '_' . $s[1]] = $id;
        echo "✅ Stock: {$s[0]} ($date) — $qty copies @ Rs.$sell\n";
    } else {
        $row = $check->fetch_assoc();
        $stockIds[$s[0] . '_' . $s[1]] = $row['daily_stock_id'];
        echo "⏭️ Stock exists: {$s[0]} ($date)\n";
    }
}

// ========================================
// 6. SHOP SALES & SALES ITEMS (orders from dealers)
// ========================================
echo "\n--- Sales Orders ---\n";

$dealerNames = array_keys($dealerMap);

$orders = [
    // [dealer_name, days_ago, items: [[product_name, days_ago_stock, qty], ...]]
    ['Perera News Agency', 0, [['Daily News', 0, 30], ['Daily Mirror', 0, 25], ['Lankadeepa', 0, 40]]],
    ['Perera News Agency', 1, [['Daily News', 1, 30], ['Daily Mirror', 1, 20], ['Lankadeepa', 1, 35]]],
    ['Silva Bookshop',     0, [['Lankadeepa', 0, 50], ['Divaina', 0, 30], ['Dinamina', 0, 25]]],
    ['Silva Bookshop',     1, [['Lankadeepa', 1, 45], ['Divaina', 1, 35]]],
    ['Fernando Papers',    0, [['Daily News', 0, 20], ['The Island', 0, 15], ['Ceylon Today', 0, 10]]],
    ['Fernando Papers',    1, [['Daily News', 1, 25], ['The Island', 1, 20]]],
    ['Jayasinghe News',    0, [['Lankadeepa', 0, 30], ['Mawbima', 0, 20], ['Rivira', 0, 15]]],
    ['Jayasinghe News',    1, [['Lankadeepa', 1, 25], ['Mawbima', 1, 25]]],
    ['Bandara Stores',     0, [['Daily Mirror', 0, 15], ['Dinamina', 0, 20], ['Lakbima', 0, 15]]],
    ['Wickrama Agency',    0, [['The Island', 0, 20], ['Daily Mirror', 0, 20], ['Thinakaran', 0, 15]]],
    ['Rathnayake Papers',  0, [['Daily News', 0, 25], ['Lankadeepa', 0, 25], ['Divaina', 0, 20]]],
    ['De Zoysa News',      0, [['Dinamina', 0, 15], ['Mawbima', 0, 20], ['Lakbima', 0, 10]]],
    // Sunday orders
    ['Perera News Agency', 3, [['Sunday Observer', 3, 40], ['Sunday Lankadeepa', 3, 50], ['Sunday Times', 3, 30]]],
    ['Silva Bookshop',     3, [['Sunday Lankadeepa', 3, 60], ['Silumina', 3, 40]]],
    ['Fernando Papers',    3, [['Sunday Observer', 3, 25], ['Sunday Island', 3, 20], ['Sunday Times', 3, 20]]],
    ['Jayasinghe News',    3, [['Sunday Lankadeepa', 3, 30], ['Sunday Rivira', 3, 25]]],
];

foreach ($orders as $order) {
    $subId = $dealerMap[$order[0]] ?? null;
    if (!$subId) { echo "⚠️ Dealer not found: {$order[0]}\n"; continue; }

    $date = date('Y-m-d', strtotime("-{$order[1]} days"));

    // Check if sale already exists for this dealer on this date
    $check = Database::search("SELECT sales_id FROM shop_sales WHERE fk_sub_id = $subId AND issued_date = '$date'");
    if ($check->num_rows > 0) {
        echo "⏭️ Order exists: {$order[0]} ($date)\n";
        continue;
    }

    $totalQty = 0;
    $totalAmount = 0;
    $itemsToInsert = [];

    foreach ($order[2] as $item) {
        $key = $item[0] . '_' . $item[1];
        $stockId = $stockIds[$key] ?? null;
        if (!$stockId) { echo "⚠️ Stock not found: $key\n"; continue; }

        // Get selling price from stock
        $priceRow = Database::search("SELECT selling_price FROM daily_stock WHERE daily_stock_id = $stockId")->fetch_assoc();
        $unitPrice = floatval($priceRow['selling_price']);
        $qty = $item[2];
        $lineTotal = $qty * $unitPrice;

        $totalQty += $qty;
        $totalAmount += $lineTotal;

        $itemsToInsert[] = [
            'stock_id' => $stockId,
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal
        ];
    }

    if (empty($itemsToInsert)) continue;

    // Get next sales_id manually (no auto_increment)
    $maxSales = Database::search("SELECT IFNULL(MAX(sales_id),0)+1 AS next_id FROM shop_sales")->fetch_assoc()['next_id'];

    // Insert shop_sales
    Database::iud("INSERT INTO shop_sales (sales_id, fk_sub_id, quantity, total_amount, issued_date, user_user_id) 
                   VALUES ($maxSales, $subId, $totalQty, $totalAmount, '$date', 1)");
    $salesId = $maxSales;

    // Insert sales_items & reduce stock
    foreach ($itemsToInsert as $idx => $it) {
        $itemId = $salesId . '_' . ($idx + 1);  // varchar PK e.g. "1_1", "1_2"
        Database::iud("INSERT INTO sales_items (sale_items_id, fk_daily_stock_id, fk_shop_sales_id, quantity, unit_price, line_total) 
                       VALUES ('$itemId', {$it['stock_id']}, $salesId, {$it['qty']}, {$it['unit_price']}, {$it['line_total']})");
        Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) - {$it['qty']} WHERE daily_stock_id = {$it['stock_id']}");
    }

    // Ledger — Sale (debit)
    addLedger($subId, 'Sale', $totalAmount, 0, "$date 08:30:00");

    echo "✅ Order: {$order[0]} ($date) — $totalQty items, Rs. " . number_format($totalAmount, 2) . "\n";
}

// ========================================
// 7. PAYMENTS (dealers paying for their orders)
// ========================================
echo "\n--- Payments ---\n";

$paymentData = [
    // [dealer_name, method, reference, amount, days_ago]
    ['Perera News Agency',  'Bank Transfer', 'BOC-2026020401', 8500.00,  1],
    ['Perera News Agency',  'Cash',          '',               5000.00,  0],
    ['Silva Bookshop',      'Bank Transfer', 'HNB-2026020301', 6000.00,  2],
    ['Silva Bookshop',      'Cheque',        'CHQ-445512',     4500.00,  0],
    ['Fernando Papers',     'Cash',          '',               5200.00,  1],
    ['Jayasinghe News',     'Bank Transfer', 'COM-2026020501', 4000.00,  1],
    ['Jayasinghe News',     'Cash',          '',               3500.00,  0],
    ['Bandara Stores',      'Cash',          '',               2500.00,  0],
    ['Wickrama Agency',     'Bank Transfer', 'SAM-2026020601', 3800.00,  0],
    ['Rathnayake Papers',   'Cash',          '',               3000.00,  0],
    ['De Zoysa News',       'Cheque',        'CHQ-778899',     2000.00,  0],
];

foreach ($paymentData as $p) {
    $subId = $dealerMap[$p[0]] ?? null;
    if (!$subId) continue;
    $date = date('Y-m-d', strtotime("-{$p[4]} days"));

    // Check if payment already exists
    $check = Database::search("SELECT payment_id FROM payments WHERE sub_id = $subId AND payment_date = '$date' AND payment_ammount = {$p[3]}");
    if ($check->num_rows > 0) {
        echo "⏭️ Payment exists: {$p[0]} ($date)\n";
        continue;
    }

    Database::iud("INSERT INTO payments (sub_id, payment_method, reference_number, payment_ammount, payment_date) 
                   VALUES ($subId, '{$p[1]}', '{$p[2]}', {$p[3]}, '$date')");

    // Ledger — Payment (credit)
    addLedger($subId, 'Payment', 0, $p[3], "$date 14:00:00");

    echo "✅ Payment: {$p[0]} — Rs. " . number_format($p[3], 2) . " via {$p[1]}\n";
}

// ========================================
// 8. RETURNS (unsold papers returned)
// ========================================
echo "\n--- Returns ---\n";

$returnData = [
    // [dealer_name, product_name, stock_days_ago, qty, value, return_days_ago, status_name]
    ['Perera News Agency', 'Daily News',     1, 5,  250.00,  0, 'Pending'],
    ['Silva Bookshop',     'Divaina',        1, 8,  360.00,  0, 'Pending'],
    ['Fernando Papers',    'Daily News',     1, 3,  150.00,  0, 'Refunded'],
    ['Jayasinghe News',    'Mawbima',        1, 4,  200.00,  0, 'Pending'],
    ['Perera News Agency', 'Daily Mirror',   1, 3,  180.00,  0, 'Refunded'],
];

// Get refund status IDs
$statusMap = [];
$rs = Database::search("SELECT refund_status_id, status FROM refund_status");
while ($r = $rs->fetch_assoc()) { $statusMap[$r['status']] = $r['refund_status_id']; }

foreach ($returnData as $ret) {
    $subId = $dealerMap[$ret[0]] ?? null;
    $key = $ret[1] . '_' . $ret[2];
    $stockId = $stockIds[$key] ?? null;
    $statusId = $statusMap[$ret[6]] ?? 1;

    if (!$subId || !$stockId) { echo "⚠️ Skipping return: {$ret[0]} / {$ret[1]}\n"; continue; }

    $date = date('Y-m-d', strtotime("-{$ret[5]} days"));

    // Check
    $check = Database::search("SELECT shop_returns_id FROM shop_returns WHERE daily_stock_id = $stockId AND sub_id = '$subId' AND return_date = '$date'");
    if ($check->num_rows > 0) {
        echo "⏭️ Return exists: {$ret[0]} / {$ret[1]}\n";
        continue;
    }

    // Get next shop_returns_id manually (no auto_increment)
    $maxRetId = Database::search("SELECT IFNULL(MAX(shop_returns_id),0)+1 AS next_id FROM shop_returns")->fetch_assoc()['next_id'];

    Database::iud("INSERT INTO shop_returns (shop_returns_id, daily_stock_id, sub_id, return_quantity, return_value, return_date, refund_status_id) 
                   VALUES ($maxRetId, $stockId, '$subId', '{$ret[3]}', {$ret[4]}, '$date', $statusId)");

    // Add back to stock
    Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) + {$ret[3]} WHERE daily_stock_id = $stockId");

    // Ledger — Return (credit)
    addLedger($subId, 'Return', 0, $ret[4], "$date 16:00:00");

    echo "✅ Return: {$ret[0]} — {$ret[3]}x {$ret[1]}, Rs. " . number_format($ret[4], 2) . "\n";
}

echo "\n<strong>🎉 Sample data seeding complete!</strong>\n";
echo "</pre>";
echo "<p><a href='home.php' style='font-size:18px;'>→ Go to Dashboard</a></p>";
