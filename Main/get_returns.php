<?php
include "../connection.php";
header('Content-Type: application/json');

$rs = Database::search("SELECT sr.*, p.product_name, sn.sub_name, rs.status 
                         FROM shop_returns sr 
                         INNER JOIN daily_stock ds ON sr.daily_stock_id = ds.daily_stock_id 
                         INNER JOIN product p ON ds.fk_product_id = p.product_id 
                         LEFT JOIN sub_name sn ON sr.sub_id = sn.sub_id 
                         LEFT JOIN refund_status rs ON sr.refund_status_id = rs.refund_status_id 
                         ORDER BY sr.shop_returns_id DESC");
$data = [];
while ($row = $rs->fetch_assoc()) { $data[] = $row; }
echo json_encode($data);
