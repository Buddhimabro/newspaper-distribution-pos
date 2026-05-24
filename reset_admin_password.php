<?php
/**
 * Admin Password Reset Utility
 * Run once: http://localhost/pos/reset_admin_password.php?password=newpassword
 * Change 'newpassword' to your desired password
 */
include "connection.php";
Database::setUpConnection();

echo "<h2>🔐 Admin Password Reset</h2><pre>";

// Get password from query parameter
$newPassword = $_GET['password'] ?? '';

if (empty($newPassword)) {
    echo "❌ ERROR: No password provided\n";
    echo "\nUsage: reset_admin_password.php?password=YourNewPassword\n";
    echo "\nExample: http://localhost/pos/reset_admin_password.php?password=admin123\n";
    exit;
}

if (strlen($newPassword) < 6) {
    echo "❌ ERROR: Password must be at least 6 characters\n";
    exit;
}

// Hash the new password
$hash = password_hash($newPassword, PASSWORD_BCRYPT);
$safeHash = Database::$connection->real_escape_string($hash);

// Update admin user password
Database::iud("UPDATE user SET password = '$safeHash' WHERE username = 'admin'");

echo "✅ Admin password reset successfully!\n";
echo "Username: admin\n";
echo "Password: $newPassword\n";
echo "Hash: $hash\n\n";
echo "You can now login with these credentials.\n";
echo "</pre>";
echo "<p><a href='index.php' style='font-size:16px;padding:8px 18px;background:#16a34a;color:#fff;border-radius:10px;text-decoration:none;display:inline-block;margin-top:10px;'>→ Go to Login</a></p>";
