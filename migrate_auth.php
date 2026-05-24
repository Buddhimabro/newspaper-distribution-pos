<?php
/**
 * Auth Migration — Hash existing passwords & ensure schema is ready
 * Safe to re-run
 */
include "connection.php";
Database::setUpConnection();

echo "<pre style='font:14px monospace;padding:20px;'>";
echo "=== AUTH MIGRATION ===\n\n";

// 1. Ensure role column exists (from previous migration)
$check = Database::search("SHOW COLUMNS FROM user LIKE 'role'");
if ($check->num_rows === 0) {
    Database::iud("ALTER TABLE user ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'");
    echo "✅ Added 'role' column to user table\n";
} else {
    echo "⏭️ 'role' column already exists\n";
}

// 2. Widen password column to hold bcrypt hashes (60 chars)
Database::iud("ALTER TABLE user MODIFY COLUMN password VARCHAR(255) NOT NULL");
echo "✅ Widened password column to VARCHAR(255)\n";

// 3. Hash any plain-text passwords (not starting with $2y$)
$users = Database::search("SELECT user_id, username, password FROM user");
$hashed = 0;
while ($u = $users->fetch_assoc()) {
    // If password doesn't look like a bcrypt hash, hash it
    if (substr($u['password'], 0, 4) !== '$2y$') {
        $hash = password_hash($u['password'], PASSWORD_BCRYPT);
        $hash = Database::$connection->real_escape_string($hash);
        Database::iud("UPDATE user SET password = '$hash' WHERE user_id = {$u['user_id']}");
        echo "✅ Hashed password for user '{$u['username']}'\n";
        $hashed++;
    } else {
        echo "⏭️ User '{$u['username']}' already has hashed password\n";
    }
}

echo "\n🎉 Migration complete! $hashed password(s) hashed.\n";
echo "</pre>";
