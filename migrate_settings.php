<?php
/**
 * Migrate system_setting table for business settings
 * - Changes setting_key to VARCHAR (for named keys like 'business_name', 'business_logo')
 * - Widens setting_value to VARCHAR(500) for file paths
 * - Seeds default values
 */
include "connection.php";
Database::setUpConnection();

echo "<h2>🔄 Migrating system_setting table</h2><pre>";

// Drop and recreate with proper structure
Database::iud("DROP TABLE IF EXISTS system_setting");
Database::iud("CREATE TABLE system_setting (
    setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(500) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "✅ Recreated system_setting table\n";

// Seed defaults
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('business_name', 'PBK POS')");
Database::iud("INSERT INTO system_setting (setting_key, setting_value) VALUES ('business_logo', 'Assets/logo.png')");
echo "✅ Seeded business_name = 'PBK POS'\n";
echo "✅ Seeded business_logo = 'Assets/logo.png'\n";

echo "\n✅ Migration complete!\n</pre>";
