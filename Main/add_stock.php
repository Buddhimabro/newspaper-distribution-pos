<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$date       = Database::$connection->real_escape_string($_POST['date'] ?? '');
$product_id = intval($_POST['fk_product_id'] ?? 0);
$qty        = intval($_POST['quantity_recevied'] ?? 0);
$unit       = floatval($_POST['unit_price'] ?? 0);
$selling    = floatval($_POST['selling_price'] ?? 0);

if (empty($date) || !$product_id || !$qty) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// Check if stock day is closed
$closedCheck = Database::search("SELECT is_closed FROM daily_stock WHERE date = '$date' AND is_closed = 1 LIMIT 1");
if ($closedCheck->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Stock for this date is CLOSED. Cannot add new stock.']);
    exit;
}

Database::iud("INSERT INTO daily_stock (date, fk_product_id, quantity_recevied, unit_price, selling_price, quantity_availalble) 
               VALUES ('$date', $product_id, $qty, $unit, $selling, '$qty')");

// Also update daily_price_table
Database::iud("INSERT INTO daily_price_table (price, fk_product_id) VALUES ($selling, $product_id) 
               ON DUPLICATE KEY UPDATE price = $selling");

logActivity('CREATE', 'stock', Database::$connection->insert_id, "Added $qty of product #$product_id for $date");

echo json_encode(['success' => true]);
