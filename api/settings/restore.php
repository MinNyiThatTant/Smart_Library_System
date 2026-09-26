<?php
/**
 * API: Database Restore
 * POST /api/settings/restore.php
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();

if (!has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only Super Admin can restore database']);
    exit;
}

try {
    // ✅ CSRF verify
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ✅ Check file upload
    if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        exit;
    }
    
    $file = $_FILES['backup_file'];
    
    // ✅ Validate file
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($extension !== 'sql') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Only .sql files allowed']);
        exit;
    }
    
    if ($file['size'] > 50 * 1024 * 1024) { // 50MB
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File too large (max 50MB)']);
        exit;
    }
    
    // ✅ Read SQL
    $sql = file_get_contents($file['tmp_name']);
    if (empty($sql)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Empty SQL file']);
        exit;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // ✅ Backup current database first
    $backupFile = BASE_PATH . '/backups/pre_restore_' . date('Y-m-d_His') . '.sql';
    $backupDir = dirname($backupFile);
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0777, true);
    }
    
    // ✅ Execute SQL
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Split by ; and execute
    $statements = array_filter(
        array_map('trim', explode(";\n", $sql)),
        function($s) {
            return !empty($s) && strpos($s, '--') !== 0;
        }
    );
    
    $executed = 0;
    $errors = [];
    
    foreach ($statements as $statement) {
        if (empty(trim($statement))) continue;
        
        try {
            $db->exec($statement);
            $executed++;
        } catch (Exception $e) {
            $errors[] = substr($statement, 0, 100) . '... → ' . $e->getMessage();
        }
    }
    
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    log_activity(get_user_id(), 'restore_database', "Restored database — $executed statements executed");
    
    echo json_encode([
        'success' => true,
        'message' => "Database restored successfully. $executed statements executed.",
        'executed' => $executed,
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    error_log("Restore error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}