<?php
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$input = json_decode(file_get_contents('php://input'), true);

$salesId  = intval($input['sales_id'] ?? 0);
$billHtml = $input['bill_html'] ?? '';
$subName  = Database::$connection->real_escape_string($input['sub_name'] ?? 'Unknown');
$date     = Database::$connection->real_escape_string($input['date'] ?? date('Y-m-d'));
$total    = floatval($input['total'] ?? 0);

if (!$salesId || empty($billHtml)) {
    echo json_encode(['success' => false, 'message' => 'Missing bill data']);
    exit;
}

// Create bills directory if it doesn't exist
$billsDir = __DIR__ . '/../bills';
if (!is_dir($billsDir)) {
    mkdir($billsDir, 0755, true);
}

// Generate unique filename: INV-{salesId}_{date}_{time}.html
$timestamp = date('His'); // HourMinuteSecond
$cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', $subName);
$filename  = "INV-{$salesId}_{$date}_{$cleanName}.html";
$filepath  = $billsDir . '/' . $filename;

// If file already exists (duplicate save), add timestamp
if (file_exists($filepath)) {
    $filename = "INV-{$salesId}_{$date}_{$timestamp}_{$cleanName}.html";
    $filepath = $billsDir . '/' . $filename;
}

// Save the bill HTML
$saved = file_put_contents($filepath, $billHtml);

if ($saved === false) {
    echo json_encode(['success' => false, 'message' => 'Failed to save bill file']);
    exit;
}

// Also save a record in the database for easy querying
// Create saved_bills table if not exists
Database::iud("CREATE TABLE IF NOT EXISTS saved_bills (
    bill_id INT AUTO_INCREMENT PRIMARY KEY,
    sales_id INT NOT NULL,
    sub_name VARCHAR(255),
    bill_date DATE,
    total_amount DECIMAL(12,2),
    filename VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

Database::iud("INSERT INTO saved_bills (sales_id, sub_name, bill_date, total_amount, filename, created_at) 
               VALUES ($salesId, '$subName', '$date', $total, '$filename', NOW())");

echo json_encode([
    'success'  => true,
    'filename' => $filename,
    'message'  => 'Bill saved successfully'
]);
