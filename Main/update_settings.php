<?php
/**
 * Update system settings (admin only)
 * POST: business_name (text), business_logo (file upload, optional)
 */
include "../connection.php";
include "activity_log_helper.php";
include "role_helper.php";
requireRole('admin');

header('Content-Type: application/json');
Database::setUpConnection();

// Update business name
if (isset($_POST['business_name'])) {
    $name = Database::$connection->real_escape_string(trim($_POST['business_name']));
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Business name cannot be empty']);
        exit;
    }
    Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('business_name', '$name')
                   ON DUPLICATE KEY UPDATE setting_value = '$name'");
}

// Update print header fields
$printFields = ['print_shop_name', 'print_subtitle', 'print_address', 'print_phone', 'print_footer', 'print_language'];
foreach ($printFields as $field) {
    if (isset($_POST[$field])) {
        $val = Database::$connection->real_escape_string(trim($_POST[$field]));
        Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('$field', '$val')
                       ON DUPLICATE KEY UPDATE setting_value = '$val'");
    }
}

// Handle logo upload
if (isset($_FILES['business_logo']) && $_FILES['business_logo']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['business_logo'];
    
    // Validate file type
    $allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: PNG, JPG, GIF, WebP, SVG']);
        exit;
    }
    
    // Max 2MB
    if ($file['size'] > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum 2MB allowed']);
        exit;
    }
    
    // Create uploads directory if not exists
    $uploadDir = '../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'business_logo_' . time() . '.' . $ext;
    $destPath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        $dbPath = 'uploads/' . $filename;
        $dbPathEsc = Database::$connection->real_escape_string($dbPath);
        
        // Delete old logo if it's in uploads/ (don't delete the default Assets/logo.png)
        $oldLogo = Database::search("SELECT setting_value FROM system_setting WHERE setting_key = 'business_logo'");
        if ($oldLogo->num_rows > 0) {
            $oldPath = $oldLogo->fetch_assoc()['setting_value'];
            if (strpos($oldPath, 'uploads/') === 0 && file_exists('../' . $oldPath)) {
                unlink('../' . $oldPath);
            }
        }
        
        Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('business_logo', '$dbPathEsc')
                       ON DUPLICATE KEY UPDATE setting_value = '$dbPathEsc'");
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
        exit;
    }
}

logActivity('UPDATE', 'settings', null, 'Updated business settings');

echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
