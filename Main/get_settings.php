<?php
/**
 * Get system settings (business name, logo)
 * GET — returns all settings as key-value pairs
 */
include "../connection.php";
header('Content-Type: application/json');
Database::setUpConnection();

$settings = [];
$rs = Database::search("SELECT setting_key, setting_value FROM system_setting");
while ($row = $rs->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

echo json_encode(['success' => true, 'settings' => $settings]);
