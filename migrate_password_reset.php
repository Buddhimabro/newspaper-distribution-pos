<?php
/**
 * Password Reset Migration
 * Creates password_resets table for forgot password functionality
 * Run once: http://localhost/pos/migrate_password_reset.php
 */
include "connection.php";
Database::setUpConnection();

echo "<h2>🔐 Password Reset Migration</h2><pre>";

// Create password_resets table
$checkTable = Database::$connection->query("SHOW TABLES LIKE 'password_resets'");
if ($checkTable->num_rows === 0) {
    Database::iud("CREATE TABLE password_resets (
        reset_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(255) UNIQUE NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
        INDEX idx_token (token),
        INDEX idx_user_id (user_id),
        INDEX idx_expires (expires_at)
    )");
    echo "✅ Created: password_resets table\n";
} else {
    echo "⏭️ Table already exists: password_resets\n";
}

echo "\n🎉 Migration complete!\n";
echo "</pre>";
echo "<p><a href='home.php' style='font-size:16px;padding:8px 18px;background:#16a34a;color:#fff;border-radius:10px;text-decoration:none;display:inline-block;margin-top:10px;'>→ Dashboard</a></p>";
