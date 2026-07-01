<?php
require_once __DIR__ . '/db.php';

try {
    echo "Starting Enterprise database migration...\n";

    $sqlFile = __DIR__ . '/../database/migration_enterprise.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("Migration file not found at $sqlFile");
    }

    $sql = file_get_contents($sqlFile);
    
    // We execute the DDL queries in the database
    // Some PDO drivers don't allow multiple statements if emulate prepares is off,
    // so we temporarily enable multi-queries or split by semicolon.
    // Let's enable emulate prepares temporarily to execute the entire batch.
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    $pdo->exec($sql);
    
    // Add avatar_path column if it does not exist (wrapped in try-catch to avoid breaking)
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) DEFAULT NULL AFTER status;");
    } catch (PDOException $ex) {
        // Ignore if column already exists
    }
    
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    echo "Enterprise database migration completed successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
