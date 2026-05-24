<?php
/**
 * MIGRATION — Adds new tables & columns for system enhancements
 * Run once: http://localhost/pos/migrate.php
 * 
 * Safe to re-run — all statements use IF NOT EXISTS / IF NOT
 */
include "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

echo "<h2>🔧 Database Migration</h2><pre>";

// ============================================
// 1. DAILY STOCK LOCK — is_closed column
// ============================================
$check = $conn->query("SHOW COLUMNS FROM daily_stock LIKE 'is_closed'");
if ($check->num_rows === 0) {
    Database::iud("ALTER TABLE daily_stock ADD COLUMN is_closed TINYINT(1) NOT NULL DEFAULT 0 AFTER quantity_availalble");
    echo "✅ Added: daily_stock.is_closed\n";
} else {
    echo "⏭️ Exists: daily_stock.is_closed\n";
}

// ============================================
// 2. STRUCTURED INVOICE NUMBERING — invoice_number column on shop_sales
// ============================================
$check = $conn->query("SHOW COLUMNS FROM shop_sales LIKE 'invoice_number'");
if ($check->num_rows === 0) {
    Database::iud("ALTER TABLE shop_sales ADD COLUMN invoice_number VARCHAR(30) NULL AFTER sales_id");
    echo "✅ Added: shop_sales.invoice_number\n";
    
    // Backfill existing sales with invoice numbers
    $rs = $conn->query("SELECT sales_id, issued_date FROM shop_sales ORDER BY sales_id ASC");
    $count = 0;
    while ($r = $rs->fetch_assoc()) {
        $d = str_replace('-', '', $r['issued_date']);
        $num = str_pad($r['sales_id'], 4, '0', STR_PAD_LEFT);
        $inv = "INV-$d-$num";
        Database::iud("UPDATE shop_sales SET invoice_number = '$inv' WHERE sales_id = {$r['sales_id']}");
        $count++;
    }
    echo "   ↳ Backfilled $count existing invoices\n";
} else {
    echo "⏭️ Exists: shop_sales.invoice_number\n";
}

// ============================================
// 3. ACTIVITY LOG table
// ============================================
Database::iud("CREATE TABLE IF NOT EXISTS activity_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(100) DEFAULT 'system',
    action VARCHAR(50) NOT NULL,
    entity VARCHAR(50) NOT NULL,
    entity_id VARCHAR(50) NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_entity (entity, entity_id),
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
)");
echo "✅ Table: activity_log\n";

// ============================================
// 4. SOFT DELETE columns — deleted_at
// ============================================
$softDeleteTables = [
    'product' => 'product',
    'publisher' => 'publisher', 
    'sub_name' => 'sub_name'
];
foreach ($softDeleteTables as $table => $label) {
    $check = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'deleted_at'");
    if ($check->num_rows === 0) {
        Database::iud("ALTER TABLE `$table` ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL");
        echo "✅ Added: $table.deleted_at\n";
    } else {
        echo "⏭️ Exists: $table.deleted_at\n";
    }
}

// ============================================
// 5. RETURN-TO-STOCK CONTROL — restore_stock column
// ============================================
$check = $conn->query("SHOW COLUMNS FROM shop_returns LIKE 'restore_stock'");
if ($check->num_rows === 0) {
    Database::iud("ALTER TABLE shop_returns ADD COLUMN restore_stock TINYINT(1) NOT NULL DEFAULT 1 AFTER refund_status_id");
    echo "✅ Added: shop_returns.restore_stock\n";
    
    // Backfill: existing Refunded returns with same-day = 1, else = 0
    Database::iud("UPDATE shop_returns SET restore_stock = 1 WHERE refund_status_id = 2");
    Database::iud("UPDATE shop_returns SET restore_stock = 0 WHERE refund_status_id != 2");
    echo "   ↳ Backfilled restore_stock for existing returns\n";
} else {
    echo "⏭️ Exists: shop_returns.restore_stock\n";
}

// ============================================
// 6. USER table — add role column for activity log context
// ============================================
$check = $conn->query("SHOW COLUMNS FROM user LIKE 'role'");
if ($check->num_rows === 0) {
    Database::iud("ALTER TABLE user ADD COLUMN role VARCHAR(20) DEFAULT 'admin' AFTER password");
    echo "✅ Added: user.role\n";
} else {
    echo "⏭️ Exists: user.role\n";
}

// ============================================
// DONE
// ============================================
echo "\n" . str_repeat('=', 50) . "\n";
echo "🎉 Migration Complete!\n";
echo str_repeat('=', 50) . "\n";
echo "</pre>";
echo "<p><a href='home.php' style='font-size:16px;padding:8px 18px;background:#16a34a;color:#fff;border-radius:10px;text-decoration:none;display:inline-block;margin-top:10px;'>→ Dashboard</a></p>";
