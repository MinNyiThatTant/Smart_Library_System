<?php
require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Check tables
    $tables = ['books', 'members', 'borrowings', 'users', 'activity_logs'];
    echo "Checking tables...\n\n";
    
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Table '{$table}' exists\n";
        } else {
            echo "❌ Table '{$table}' does NOT exist\n";
        }
    }
    
    // Count records
    echo "\nRecord counts:\n";
    foreach ($tables as $table) {
        $stmt = $db->query("SELECT COUNT(*) as count FROM {$table}");
        $count = $stmt->fetch()['count'] ?? 0;
        echo "📊 {$table}: {$count} records\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>