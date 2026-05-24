<?php
/**
 * Get activity log entries
 * GET: ?limit=50&entity=sale&date=YYYY-MM-DD (all optional)
 */
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$limit  = intval($_GET['limit'] ?? 100);
$entity = isset($_GET['entity']) ? Database::$connection->real_escape_string($_GET['entity']) : '';
$date   = isset($_GET['date']) ? Database::$connection->real_escape_string($_GET['date']) : '';

$where = "1=1";
if ($entity) $where .= " AND entity = '$entity'";
if ($date)   $where .= " AND DATE(created_at) = '$date'";

$rs = Database::search("SELECT * FROM activity_log WHERE $where ORDER BY log_id DESC LIMIT $limit");
$data = [];
while ($row = $rs->fetch_assoc()) { $data[] = $row; }
echo json_encode($data);
