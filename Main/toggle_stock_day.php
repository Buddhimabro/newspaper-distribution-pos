<?php
/**
 * Close/Open stock for a given date
 * POST: date, action ('close' or 'open')
 */
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('manager');
header('Content-Type: application/json');
Database::setUpConnection();

$date   = Database::$connection->real_escape_string($_POST['date'] ?? '');
$action = $_POST['action'] ?? '';

if (empty($date) || !in_array($action, ['close', 'open'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid date or action']);
    exit;
}

$isClosed = ($action === 'close') ? 1 : 0;

// Check if there is stock for this date
$check = Database::search("SELECT COUNT(*) AS c FROM daily_stock WHERE date = '$date'");
if ($check->fetch_assoc()['c'] == 0) {
    echo json_encode(['success' => false, 'message' => 'No stock records found for this date']);
    exit;
}

Database::iud("UPDATE daily_stock SET is_closed = $isClosed WHERE date = '$date'");

logActivity(strtoupper($action), 'stock_day', $date, ($action === 'close' ? 'Closed' : 'Reopened') . " stock for $date");

echo json_encode(['success' => true, 'message' => "Stock for $date has been " . ($action === 'close' ? 'closed' : 'reopened')]);
