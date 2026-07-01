<?php
require_once __DIR__ . '/db.php';

try {
    echo "Starting migration...\n";

    // Disable foreign key checks to drop tables cleanly
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // Drop tables if they exist
    $tables = ['activity_logs', 'attendance', 'housekeeping', 'maintenance_requests', 'notifications', 'payments', 'bookings', 'rooms', 'users', 'staff', 'settings'];
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `$table`");
        echo "Dropped table: $table\n";
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Read and execute hotel.sql
    $sqlFile = __DIR__ . '/../database/hotel.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL schema file not found at $sqlFile");
    }

    $sql = file_get_contents($sqlFile);
    // Since hotel.sql might contain CREATE DATABASE, let's remove database creation or just execute it directly
    // PDO can only execute one query at a time if emulate prepares is off, but exec can do multiple queries if semi-colon separated
    $pdo->exec($sql);
    
    echo "Database migration and seeding completed successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
