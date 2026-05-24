<?php
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

// Create table if not exists (safe guard)
Database::iud("CREATE TABLE IF NOT EXISTS saved_bills (
    bill_id INT AUTO_INCREMENT PRIMARY KEY,
    sales_id INT NOT NULL,
    sub_name VARCHAR(255),
    bill_date DATE,
    total_amount DECIMAL(12,2),
    filename VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$rs = Database::search("SELECT sb.*, IFNULL(ss.invoice_number, CONCAT('INV-', sb.sales_id)) AS invoice_number 
                        FROM saved_bills sb 
                        LEFT JOIN shop_sales ss ON sb.sales_id = ss.sales_id 
                        ORDER BY sb.created_at DESC LIMIT 100");

$bills = [];
while ($row = $rs->fetch_assoc()) {
    $bills[] = $row;
}

echo json_encode($bills);
