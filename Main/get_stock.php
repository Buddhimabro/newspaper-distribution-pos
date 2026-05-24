<?php
include "../connection.php";
header('Content-Type: application/json');

$dateFilter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$rs = Database::search("SELECT ds.daily_stock_id, ds.date, ds.fk_product_id, ds.quantity_recevied, ds.unit_price, ds.selling_price, ds.quantity_availalble, ds.is_closed,
                         p.product_name 
                         FROM daily_stock ds 
                         INNER JOIN product p ON ds.fk_product_id = p.product_id 
                         WHERE ds.date = '$dateFilter'
                         ORDER BY ds.daily_stock_id DESC");
$data = [];
while ($row = $rs->fetch_assoc()) { $data[] = $row; }
echo json_encode($data);
