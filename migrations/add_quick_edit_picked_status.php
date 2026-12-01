<?php
/**
 * Migration: Add global Quick Product Edit picking status columns to products table
 * Columns: is_picked, picked_at, picked_by + composite index idx_prod_del_picked
 */

require_once __DIR__ . '/../config/config.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Starting Quick Product Edit picking status migration...\n";

    $columns = [];
    $stmt = $db->query("SHOW COLUMNS FROM products");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[$row['Field']] = true;
    }

    if (!isset($columns['is_picked'])) {
        $db->exec("ALTER TABLE products ADD COLUMN is_picked TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
        echo "Added column is_picked to products\n";
    }
    if (!isset($columns['picked_at'])) {
        $db->exec("ALTER TABLE products ADD COLUMN picked_at DATETIME DEFAULT NULL AFTER is_picked");
        echo "Added column picked_at to products\n";
    }
    if (!isset($columns['picked_by'])) {
        $db->exec("ALTER TABLE products ADD COLUMN picked_by INT(10) UNSIGNED DEFAULT NULL AFTER picked_at");
        echo "Added column picked_by to products\n";
    }

    $indexes = [];
    $idxStmt = $db->query("SHOW INDEX FROM products");
    while ($row = $idxStmt->fetch(PDO::FETCH_ASSOC)) {
        $indexes[$row['Key_name']] = true;
    }

    if (!isset($indexes['idx_prod_del_picked'])) {
        $db->exec("ALTER TABLE products ADD INDEX idx_prod_del_picked (deleted_at, is_picked, picked_at)");
        echo "Added index idx_prod_del_picked on products\n";
    }

    echo "Quick Product Edit picking status migration completed successfully.\n";
} catch (Throwable $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
