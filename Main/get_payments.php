<?php
include "../connection.php";
header('Content-Type: application/json');

$rs = Database::search("SELECT py.*, sn.sub_name 
                         FROM payments py 
                         LEFT JOIN sub_name sn ON py.sub_id = sn.sub_id 
                         ORDER BY py.payment_id DESC");
$data = [];
while ($row = $rs->fetch_assoc()) { $data[] = $row; }
echo json_encode($data);
