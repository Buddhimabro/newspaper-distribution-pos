<?php
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$id      = intval($_POST['daily_stock_id'] ?? 0);
$qty     = intval($_POST['quantity_recevied'] ?? 0);
$unit    = floatval($_POST['unit_price'] ?? 0);
$selling = floatval($_POST['selling_price'] ?? 0);

if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

// Check if stock day is closed
$closedCheck = Database::search("SELECT is_closed FROM daily_stock WHERE daily_stock_id = $id AND is_closed = 1");
if ($closedCheck->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Stock day is CLOSED. Cannot edit.']);
    exit;
}

// Calculate how much was sold so far: old_received - old_available = sold
$old = Database::search("SELECT quantity_recevied, CAST(quantity_availalble AS UNSIGNED) AS avail FROM daily_stock WHERE daily_stock_id = $id")->fetch_assoc();
$oldReceived = intval($old['quantity_recevied']);
$oldAvail    = intval($old['avail']);
$sold        = $oldReceived - $oldAvail;
$newAvail    = max(0, $qty - $sold);

Database::iud("UPDATE daily_stock SET quantity_recevied=$qty, unit_price=$unit, selling_price=$selling, quantity_availalble='$newAvail' WHERE daily_stock_id=$id");

logActivity('UPDATE', 'stock', $id, "Updated stock: qty=$qty, unit=$unit, sell=$selling");

echo json_encode(['success' => true]);
