<?php
require_once '../config/database.php';

try {
    // Read and execute the migration
    $sql = file_get_contents('bulk_pricing_migration.sql');
    $pdo->exec($sql);
    echo "Migration executed successfully! Bulk pricing table created.";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage();
}
?>