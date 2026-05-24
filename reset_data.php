<?php
/**
 * RESET & RESEED — Cleans ALL data and inserts fresh trial data
 * Run: http://localhost/pos/reset_data.php
 * 
 * Today's date is used as the base for stock & orders.
 */
include "connection.php";
Database::setUpConnection();

echo "<h2>🔄 Reset & Reseed — PBK POS System</h2><pre>";

// Helper: insert a ledger entry
function addLedger($subId, $type, $debit, $credit, $createdAt) {
    $bal = Database::search("SELECT IFNULL(balance_after, 0) AS bal FROM ledger WHERE sub_id = $subId ORDER BY ledger_id DESC LIMIT 1");
    $current = ($bal->num_rows > 0) ? floatval($bal->fetch_assoc()['bal']) : 0;
    $newBal = $current + $debit - $credit;
    Database::iud("INSERT INTO ledger (sub_id, transaction_type, debit, credit, balance_after, created_at) 
                   VALUES ($subId, '$type', $debit, $credit, $newBal, '$createdAt')");
}

// ========================================
// STEP 1: CLEAN ALL DATA (FK-safe order)
// ========================================
echo "🗑️ Cleaning all data...\n";

Database::iud("SET FOREIGN_KEY_CHECKS = 0");

$tables = ['saved_bills', 'activity_log', 'dealer_settlements', 'ledger', 'sales_items', 'shop_sales', 'shop_returns', 'payments', 'daily_stock', 'product', 'publisher', 'sub_name', 'refund_status', 'daily_price_table', 'system_setting', 'user'];
foreach ($tables as $t) {
    Database::iud("TRUNCATE TABLE `$t`");
    echo "   ✅ Cleared: $t\n";
}

// Also delete saved bill HTML files
$billDir = __DIR__ . '/bills';
if (is_dir($billDir)) {
    $files = glob($billDir . '/*.html');
    foreach ($files as $f) { unlink($f); }
    echo "   ✅ Cleared " . count($files) . " saved bill files\n";
}

Database::iud("SET FOREIGN_KEY_CHECKS = 1");

echo "\n✅ All data cleaned!\n\n";

// ========================================
// SYSTEM SETTINGS
// ========================================
echo "--- System Settings ---\n";
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('business_name', 'PBK POS')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('business_logo', 'Assets/logo.png')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('print_shop_name', 'PBK DISTRIBUTERS')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('print_subtitle', 'Newspaper & Magazine Distribution')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('print_address', 'Sri Lanka')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('print_phone', '0XX-XXXXXXX')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('print_footer', 'Thank you for your business!\nGoods once sold cannot be returned\nwithout prior agreement.')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('print_language', 'sinhala')");
echo "✅ Business name, logo, print header & language set\n\n";

// ========================================
// STEP 2: PUBLISHERS
// ========================================
echo "--- Publishers ---\n";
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
    Database::iud("INSERT INTO publisher (publisher_name) VALUES ('$p')");
    echo "✅ $p\n";
}
$pubMap = [];
$rs = Database::search("SELECT publisher_id, publisher_name FROM publisher");
while ($r = $rs->fetch_assoc()) { $pubMap[$r['publisher_name']] = $r['publisher_id']; }

// ========================================
// STEP 3: PRODUCTS
// ========================================
echo "\n--- Products ---\n";
$products = [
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
    $pubId = $pubMap[$prod[1]];
    Database::iud("INSERT INTO product (product_name, fk_publisher_id) VALUES ('{$prod[0]}', $pubId)");
    echo "✅ {$prod[0]}\n";
}
$prodMap = [];
$rs = Database::search("SELECT product_id, product_name FROM product");
while ($r = $rs->fetch_assoc()) { $prodMap[$r['product_name']] = $r['product_id']; }

// ========================================
// STEP 4: REFUND STATUS
// ========================================
echo "\n--- Refund Statuses ---\n";
$statuses = [1 => 'Pending', 2 => 'Refunded', 3 => 'Rejected'];
foreach ($statuses as $id => $st) {
    Database::iud("INSERT INTO refund_status (refund_status_id, status) VALUES ($id, '$st')");
    echo "✅ $st\n";
}

// ========================================
// STEP 5: DEFAULT USERS
// ========================================
echo "\n--- Users ---\n";
$adminHash = password_hash('admin123', PASSWORD_BCRYPT);
Database::iud("INSERT INTO user (username, password, role) VALUES ('admin', '$adminHash', 'admin')");
echo "✅ admin / admin123 (Admin)\n";

$managerHash = password_hash('manager123', PASSWORD_BCRYPT);
Database::iud("INSERT INTO user (username, password, role) VALUES ('manager', '$managerHash', 'manager')");
echo "✅ manager / manager123 (Manager)\n";

$operatorHash = password_hash('user123', PASSWORD_BCRYPT);
Database::iud("INSERT INTO user (username, password, role) VALUES ('cashier', '$operatorHash', 'operator')");
echo "✅ cashier / user123 (Operator)\n";

// ========================================
// STEP 6: SUB-DEALERS
// ========================================
echo "\n--- Sub-Dealers ---\n";
$dealers = [
    ['Perera News Agency', 'Kamal Perera',      '0771234567', 'No. 45, Galle Road, Colombo 03'],
    ['Silva Bookshop',     'Nimal Silva',       '0769876543', 'No. 12, Main Street, Kandy'],
    ['Fernando Papers',    'Sunil Fernando',    '0712345678', 'No. 78, Negombo Road, Wattala'],
    ['Jayasinghe News',    'Ruwan Jayasinghe',  '0753456789', 'No. 23, Station Road, Gampaha'],
    ['Bandara Stores',     'Chaminda Bandara',  '0784567890', 'No. 5, Kurunegala Road, Dambulla'],
    ['Wickrama Agency',    'Asanka Wickrama',   '0725678901', 'No. 99, Matara Road, Galle'],
    ['Rathnayake Papers',  'Dinesh Rathnayake', '0766789012', 'No. 33, Colombo Road, Kurunegala'],
    ['De Zoysa News',      'Lasith De Zoysa',   '0747890123', 'No. 15, Kandy Road, Matale'],
];
foreach ($dealers as $d) {
    Database::iud("INSERT INTO sub_name (sub_name, owner_name, mobile_number, address) 
                   VALUES ('{$d[0]}', '{$d[1]}', '{$d[2]}', '{$d[3]}')");
    echo "✅ {$d[0]} — {$d[1]}\n";
}
$dealerMap = [];
$rs = Database::search("SELECT sub_id, sub_name FROM sub_name");
while ($r = $rs->fetch_assoc()) { $dealerMap[$r['sub_name']] = $r['sub_id']; }

// ========================================
// STEP 7: DAILY STOCK (today + yesterday + 2 days ago)
// ========================================
echo "\n--- Daily Stock ---\n";

$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$twoDaysAgo = date('Y-m-d', strtotime('-2 days'));

$stockData = [
    // TODAY's stock
    ['Daily News',    $today, 200, 40.00, 50.00],
    ['Dinamina',      $today, 180, 30.00, 40.00],
    ['Lankadeepa',    $today, 250, 35.00, 50.00],
    ['Daily Mirror',  $today, 150, 45.00, 60.00],
    ['The Island',    $today, 120, 45.00, 60.00],
    ['Divaina',       $today, 200, 30.00, 45.00],
    ['Mawbima',       $today, 160, 35.00, 50.00],
    ['Rivira',        $today, 140, 30.00, 45.00],
    ['Ceylon Today',  $today, 100, 50.00, 70.00],
    ['Lakbima',       $today, 120, 35.00, 50.00],
    ['Thinakaran',    $today, 100, 35.00, 50.00],

    // YESTERDAY's stock
    ['Daily News',    $yesterday, 180, 40.00, 50.00],
    ['Dinamina',      $yesterday, 160, 30.00, 40.00],
    ['Lankadeepa',    $yesterday, 220, 35.00, 50.00],
    ['Daily Mirror',  $yesterday, 140, 45.00, 60.00],
    ['The Island',    $yesterday, 100, 45.00, 60.00],
    ['Divaina',       $yesterday, 180, 30.00, 45.00],
    ['Mawbima',       $yesterday, 150, 35.00, 50.00],
    ['Rivira',        $yesterday, 120, 30.00, 45.00],
    ['Ceylon Today',  $yesterday,  80, 50.00, 70.00],
    ['Lakbima',       $yesterday, 100, 35.00, 50.00],

    // 2 DAYS AGO (Sunday papers + magazines)
    ['Sunday Observer',   $twoDaysAgo, 200, 60.00, 80.00],
    ['Sunday Lankadeepa', $twoDaysAgo, 250, 50.00, 70.00],
    ['Sunday Times',      $twoDaysAgo, 180, 70.00, 100.00],
    ['Sunday Island',     $twoDaysAgo, 120, 60.00, 80.00],
    ['Silumina',          $twoDaysAgo, 200, 45.00, 65.00],
    ['Sunday Rivira',     $twoDaysAgo, 150, 45.00, 65.00],
    ['Navaliya',          $twoDaysAgo, 100, 80.00, 120.00],
    ['Sathi Aga',         $twoDaysAgo,  80, 60.00, 100.00],
    ['Vanitha Viththi',   $twoDaysAgo,  70, 70.00, 110.00],
];

$stockIds = [];
foreach ($stockData as $s) {
    $pid = $prodMap[$s[0]];
    Database::iud("INSERT INTO daily_stock (date, fk_product_id, quantity_recevied, unit_price, selling_price, quantity_availalble) 
                   VALUES ('{$s[1]}', $pid, {$s[2]}, {$s[3]}, {$s[4]}, '{$s[2]}')");
    $id = Database::$connection->insert_id;
    $stockIds[$s[0] . '|' . $s[1]] = $id;
    echo "✅ {$s[0]} ({$s[1]}) — {$s[2]} copies @ Rs.{$s[4]}\n";
}

// ========================================
// STEP 8: SALES ORDERS
// ========================================
echo "\n--- Sales Orders ---\n";

$orders = [
    // YESTERDAY's orders
    ['Perera News Agency', $yesterday, [
        ['Daily News', $yesterday, 35], ['Daily Mirror', $yesterday, 25], ['Lankadeepa', $yesterday, 45]
    ]],
    ['Silva Bookshop', $yesterday, [
        ['Lankadeepa', $yesterday, 50], ['Divaina', $yesterday, 35], ['Dinamina', $yesterday, 30]
    ]],
    ['Fernando Papers', $yesterday, [
        ['Daily News', $yesterday, 25], ['The Island', $yesterday, 20], ['Ceylon Today', $yesterday, 15]
    ]],
    ['Jayasinghe News', $yesterday, [
        ['Lankadeepa', $yesterday, 30], ['Mawbima', $yesterday, 25], ['Rivira', $yesterday, 20]
    ]],
    ['Bandara Stores', $yesterday, [
        ['Daily Mirror', $yesterday, 20], ['Dinamina', $yesterday, 25], ['Lakbima', $yesterday, 20]
    ]],
    ['Wickrama Agency', $yesterday, [
        ['The Island', $yesterday, 20], ['Daily Mirror', $yesterday, 25], ['Thinakaran', $yesterday, 15]
    ]],
    ['Rathnayake Papers', $yesterday, [
        ['Daily News', $yesterday, 30], ['Lankadeepa', $yesterday, 30], ['Divaina', $yesterday, 25]
    ]],
    ['De Zoysa News', $yesterday, [
        ['Dinamina', $yesterday, 20], ['Mawbima', $yesterday, 25], ['Lakbima', $yesterday, 15]
    ]],

    // 2 DAYS AGO — Sunday papers
    ['Perera News Agency', $twoDaysAgo, [
        ['Sunday Observer', $twoDaysAgo, 40], ['Sunday Lankadeepa', $twoDaysAgo, 50], ['Sunday Times', $twoDaysAgo, 30]
    ]],
    ['Silva Bookshop', $twoDaysAgo, [
        ['Sunday Lankadeepa', $twoDaysAgo, 60], ['Silumina', $twoDaysAgo, 40]
    ]],
    ['Fernando Papers', $twoDaysAgo, [
        ['Sunday Observer', $twoDaysAgo, 25], ['Sunday Island', $twoDaysAgo, 20], ['Sunday Times', $twoDaysAgo, 20]
    ]],
    ['Jayasinghe News', $twoDaysAgo, [
        ['Sunday Lankadeepa', $twoDaysAgo, 30], ['Sunday Rivira', $twoDaysAgo, 25]
    ]],
    ['Bandara Stores', $twoDaysAgo, [
        ['Silumina', $twoDaysAgo, 35], ['Sunday Rivira', $twoDaysAgo, 20]
    ]],
    ['Wickrama Agency', $twoDaysAgo, [
        ['Sunday Island', $twoDaysAgo, 25], ['Sunday Times', $twoDaysAgo, 15]
    ]],

    // TODAY's orders (a few morning orders)
    ['Perera News Agency', $today, [
        ['Daily News', $today, 40], ['Lankadeepa', $today, 50], ['Daily Mirror', $today, 30]
    ]],
    ['Silva Bookshop', $today, [
        ['Lankadeepa', $today, 55], ['Divaina', $today, 40], ['Dinamina', $today, 25]
    ]],
    ['Fernando Papers', $today, [
        ['Daily News', $today, 30], ['The Island', $today, 20], ['Ceylon Today', $today, 12]
    ]],
    ['Jayasinghe News', $today, [
        ['Lankadeepa', $today, 35], ['Mawbima', $today, 20], ['Rivira', $today, 15]
    ]],
];

$salesCount = 0;
foreach ($orders as $order) {
    $subId = $dealerMap[$order[0]];
    $date = $order[1];

    $totalQty = 0;
    $totalAmount = 0;
    $items = [];

    foreach ($order[2] as $item) {
        $key = $item[0] . '|' . $item[1];
        $stockId = $stockIds[$key] ?? null;
        if (!$stockId) { echo "⚠️ Stock not found: $key\n"; continue; }

        $priceRow = Database::search("SELECT selling_price FROM daily_stock WHERE daily_stock_id = $stockId")->fetch_assoc();
        $unitPrice = floatval($priceRow['selling_price']);
        $qty = $item[2];
        $lineTotal = $qty * $unitPrice;
        $totalQty += $qty;
        $totalAmount += $lineTotal;
        $items[] = ['stock_id' => $stockId, 'qty' => $qty, 'unit_price' => $unitPrice, 'line_total' => $lineTotal];
    }

    if (empty($items)) continue;

    $salesId = Database::search("SELECT IFNULL(MAX(sales_id),0)+1 AS n FROM shop_sales")->fetch_assoc()['n'];
    $invoiceDate = str_replace('-', '', $date);
    $invoiceNum = 'INV-' . $invoiceDate . '-' . str_pad($salesId, 4, '0', STR_PAD_LEFT);

    Database::iud("INSERT INTO shop_sales (sales_id, invoice_number, fk_sub_id, quantity, total_amount, issued_date, user_user_id) 
                   VALUES ($salesId, '$invoiceNum', $subId, $totalQty, $totalAmount, '$date', 1)");

    foreach ($items as $idx => $it) {
        $itemId = $salesId . '_' . ($idx + 1);
        Database::iud("INSERT INTO sales_items (sale_items_id, fk_daily_stock_id, fk_shop_sales_id, quantity, unit_price, line_total) 
                       VALUES ('$itemId', {$it['stock_id']}, $salesId, {$it['qty']}, {$it['unit_price']}, {$it['line_total']})");
        Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) - {$it['qty']} WHERE daily_stock_id = {$it['stock_id']}");
    }

    $hour = ($date === $today) ? '07:30:00' : ($date === $yesterday ? '08:00:00' : '07:00:00');
    addLedger($subId, 'Sale', $totalAmount, 0, "$date $hour");
    $salesCount++;
    echo "✅ {$order[0]} ($date) — $totalQty items, Rs. " . number_format($totalAmount, 2) . "\n";
}

// ========================================
// STEP 9: PAYMENTS
// ========================================
echo "\n--- Payments ---\n";

$paymentData = [
    // Yesterday's payments
    ['Perera News Agency',  'Cash',          '',               5000.00,  $yesterday],
    ['Perera News Agency',  'Bank Transfer', 'BOC-2026020701', 6000.00,  $yesterday],
    ['Silva Bookshop',      'Bank Transfer', 'HNB-2026020701', 5500.00,  $yesterday],
    ['Fernando Papers',     'Cash',          '',               4000.00,  $yesterday],
    ['Jayasinghe News',     'Bank Transfer', 'COM-2026020701', 3500.00,  $yesterday],
    ['Bandara Stores',      'Cash',          '',               3000.00,  $yesterday],
    ['Wickrama Agency',     'Bank Transfer', 'SAM-2026020701', 3200.00,  $yesterday],
    ['Rathnayake Papers',   'Cash',          '',               4000.00,  $yesterday],
    ['De Zoysa News',       'Cash',          '',               2500.00,  $yesterday],

    // 2 days ago payments
    ['Perera News Agency',  'Cheque',        'CHQ-990011',     8000.00,  $twoDaysAgo],
    ['Silva Bookshop',      'Cash',          '',               4000.00,  $twoDaysAgo],
    ['Fernando Papers',     'Bank Transfer', 'BOC-2026020601', 3500.00,  $twoDaysAgo],

    // Today's payments
    ['Perera News Agency',  'Cash',          '',               3000.00,  $today],
    ['Silva Bookshop',      'Cheque',        'CHQ-112233',     5000.00,  $today],
    ['Jayasinghe News',     'Cash',          '',               4000.00,  $today],
    ['Bandara Stores',      'Bank Transfer', 'HNB-2026020801', 2000.00,  $today],
];

foreach ($paymentData as $p) {
    $subId = $dealerMap[$p[0]];
    Database::iud("INSERT INTO payments (sub_id, payment_method, reference_number, payment_ammount, payment_date) 
                   VALUES ($subId, '{$p[1]}', '{$p[2]}', {$p[3]}, '{$p[4]}')");
    addLedger($subId, 'Payment', 0, $p[3], "{$p[4]} 14:00:00");
    echo "✅ {$p[0]} — Rs. " . number_format($p[3], 2) . " ({$p[1]}) on {$p[4]}\n";
}

// ========================================
// STEP 10: RETURNS (status-aware — only Refunded hits ledger)
// ========================================
echo "\n--- Returns ---\n";

$returnData = [
    // [dealer, product, stock_date, qty, value, return_date, status]
    ['Perera News Agency', 'Daily News',    $yesterday, 5,  250.00,  $today,     'Pending'],
    ['Perera News Agency', 'Daily Mirror',  $yesterday, 3,  180.00,  $today,     'Refunded'],
    ['Silva Bookshop',     'Divaina',       $yesterday, 8,  360.00,  $today,     'Pending'],
    ['Fernando Papers',    'Daily News',    $yesterday, 4,  200.00,  $today,     'Refunded'],
    ['Jayasinghe News',    'Mawbima',       $yesterday, 5,  250.00,  $today,     'Pending'],
    ['Bandara Stores',     'Dinamina',      $yesterday, 3,  120.00,  $yesterday, 'Refunded'],
    ['Wickrama Agency',    'Thinakaran',    $yesterday, 4,  200.00,  $yesterday, 'Rejected'],
    ['Rathnayake Papers',  'Lankadeepa',    $yesterday, 6,  300.00,  $today,     'Pending'],
];

$statusIdMap = ['Pending' => 1, 'Refunded' => 2, 'Rejected' => 3];

foreach ($returnData as $ret) {
    $subId = $dealerMap[$ret[0]];
    $key = $ret[1] . '|' . $ret[2];
    $stockId = $stockIds[$key] ?? null;
    if (!$stockId) { echo "⚠️ Stock not found: $key\n"; continue; }

    $statusId = $statusIdMap[$ret[6]];
    $maxRetId = Database::search("SELECT IFNULL(MAX(shop_returns_id),0)+1 AS n FROM shop_returns")->fetch_assoc()['n'];

    // Determine if stock should be restored: same-day returns only
    $stockDate = Database::search("SELECT date FROM daily_stock WHERE daily_stock_id = $stockId")->fetch_assoc()['date'];
    $shouldRestore = ($ret[5] === $stockDate) ? 1 : 0;

    Database::iud("INSERT INTO shop_returns (shop_returns_id, daily_stock_id, sub_id, return_quantity, return_value, return_date, refund_status_id, restore_stock) 
                   VALUES ($maxRetId, $stockId, '$subId', '{$ret[3]}', {$ret[4]}, '{$ret[5]}', $statusId, $shouldRestore)");

    // Only Refunded returns affect stock + ledger
    if ($ret[6] === 'Refunded') {
        if ($shouldRestore) {
            Database::iud("UPDATE daily_stock SET quantity_availalble = CAST(quantity_availalble AS UNSIGNED) + {$ret[3]} WHERE daily_stock_id = $stockId");
        }
        addLedger($subId, 'Return', 0, $ret[4], "{$ret[5]} 16:00:00");
        echo "✅ {$ret[0]} — {$ret[3]}x {$ret[1]} (Refunded ✓ ledger credited" . ($shouldRestore ? ', stock restored' : ', no stock restore') . ")\n";
    } else {
        echo "✅ {$ret[0]} — {$ret[3]}x {$ret[1]} ({$ret[6]} — no ledger impact)\n";
    }
}

// ========================================
// SUMMARY
// ========================================
echo "\n" . str_repeat('=', 50) . "\n";
echo "🎉 RESET & RESEED COMPLETE!\n";
echo str_repeat('=', 50) . "\n\n";

$countProducts = Database::search("SELECT COUNT(*) AS c FROM product")->fetch_assoc()['c'];
$countDealers  = Database::search("SELECT COUNT(*) AS c FROM sub_name")->fetch_assoc()['c'];
$countStock    = Database::search("SELECT COUNT(*) AS c FROM daily_stock")->fetch_assoc()['c'];
$countSales    = Database::search("SELECT COUNT(*) AS c FROM shop_sales")->fetch_assoc()['c'];
$countPayments = Database::search("SELECT COUNT(*) AS c FROM payments")->fetch_assoc()['c'];
$countReturns  = Database::search("SELECT COUNT(*) AS c FROM shop_returns")->fetch_assoc()['c'];
$countLedger   = Database::search("SELECT COUNT(*) AS c FROM ledger")->fetch_assoc()['c'];

echo "📦 Publishers:  " . count($publishers) . "\n";
echo "📰 Products:    $countProducts\n";
echo "🏪 Dealers:     $countDealers\n";
echo "📋 Stock:       $countStock records\n";
echo "🧾 Sales:       $countSales orders\n";
echo "💰 Payments:    $countPayments records\n";
echo "↩️  Returns:     $countReturns records\n";
echo "📒 Ledger:      $countLedger entries\n";

echo "\n🔐 Login: admin / admin123\n";
echo "</pre>";
echo "<p><a href='home.php' style='font-size:18px;padding:10px 20px;background:#16a34a;color:#fff;border-radius:10px;text-decoration:none;display:inline-block;margin-top:10px;'>→ Go to Dashboard</a></p>";
