<?php
include "../connection.php";
header('Content-Type: application/json');

$rs = Database::search("SELECT p.product_id, p.product_name, p.fk_publisher_id, pb.publisher_name 
                         FROM product p 
                         LEFT JOIN publisher pb ON p.fk_publisher_id = pb.publisher_id 
                         WHERE p.deleted_at IS NULL
                         ORDER BY p.product_id DESC");

$products = [];
while ($row = $rs->fetch_assoc()) {
    $products[] = $row;
}

echo json_encode($products);
