<?php
include "../connection.php";
header('Content-Type: application/json');

$rs = Database::search("SELECT * FROM sub_name WHERE deleted_at IS NULL ORDER BY sub_id DESC");
$data = [];
while ($row = $rs->fetch_assoc()) { $data[] = $row; }
echo json_encode($data);
