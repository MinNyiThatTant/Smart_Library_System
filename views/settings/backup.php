<?php
/**
 * Backup & Restore UI
 */
$page_title = 'Backup & Restore';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to access backup.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$isSuperAdmin = has_role('super_admin');

// ✅ Get existing backups
$backupDir = BASE_PATH . '/backups/';
$backups = [];

if (is_dir($backupDir)) {
    $files = glob($backupDir . '*.sql');
    foreach ($files as $file) {
        $backups[] = [
            'name' => basename($file),
            'size' => filesize($file),
            'date' => filemtime($file)
        ];
    }
    // Sort by date desc
    usort($backups, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-database me-2"></i>Backup & Restore
    </h1>
    <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Settings
    </a>
</div>

<div class="row">
    <!-- ✅ Backup Section -->
    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3 bg-success text-white">
                <h6 class="m-0 font-weight-bold">
                    <i class="fas fa-download me-2"></i>Download Backup
                </h6>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Create a complete backup of your database. The file will be downloaded as <code>.sql</code> format.
                </p>
                
                <div class="alert alert-info small">
                    <i class="fas fa-info-circle me-1"></i>
                    <strong>Includes:</strong> All tables, data, and structure
                </div>
                
                <button class="btn btn-success btn-lg w-100" onclick="downloadBackup()">
                    <i class="fas fa-download me-2"></i>Download Backup (.sql)
                </button>
            </div>
        </div>
    </div>

    <!-- ✅ Restore Section — Super Admin Only -->
    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3 bg-warning text-dark">
                <h6 class="m-0 font-weight-bold">
                    <i class="fas fa-upload me-2"></i>Restore from Backup
                </h6>
            </div>
            <div class="card-body">
                <?php if (!$isSuperAdmin): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-lock me-1"></i>
                        <strong>Restricted:</strong> Only Super Admin can restore.
                    </div>
                <?php else: ?>
                    <p class="text-muted">
                        Upload a <code>.sql</code> backup file to restore your database.
                    </p>
                    
                    <div class="alert alert-danger small">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <strong>Warning:</strong> This will <strong>overwrite</strong> all current data!
                    </div>
                    
                    <form id="restoreForm" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <input type="file" name="backup_file" id="backupFile" 
                                   class="form-control" accept=".sql" required>
                            <small class="text-muted">Max 50MB, .sql only</small>
                        </div>
                        
                        <button type="submit" class="btn btn-warning btn-lg w-100">
                            <i class="fas fa-upload me-2"></i>Restore Database
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ✅ Existing Backups -->
<?php if (!empty($backups)): ?>
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-history me-2"></i>Recent Backups
        </h6>
        <span class="badge bg-primary"><?php echo count($backups); ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Filename</th>
                        <th>Size</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($backups as $i => $b): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><code><?php echo htmlspecialchars($b['name']); ?></code></td>
                            <td><?php echo number_format($b['size'] / 1024, 2); ?> KB</td>
                            <td><?php echo date('M d, Y H:i', $b['date']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ✅ System Info -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-info-circle me-2"></i>System Information
        </h6>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <small class="text-muted">Database</small>
                <div><strong><?php echo defined('DB_NAME') ? DB_NAME : 'smart_library'; ?></strong></div>
            </div>
            <div class="col-md-3">
                <small class="text-muted">PHP Version</small>
                <div><strong><?php echo phpversion(); ?></strong></div>
            </div>
            <div class="col-md-3">
                <small class="text-muted">MySQL Version</small>
                <div>
                    <strong>
                        <?php 
                        try {
                            $db = Database::getInstance()->getConnection();
                            echo $db->getAttribute(PDO::ATTR_SERVER_VERSION);
                        } catch (Exception $e) {
                            echo 'Unknown';
                        }
                        ?>
                    </strong>
                </div>
            </div>
            <div class="col-md-3">
                <small class="text-muted">App Version</small>
                <div><strong><?php echo APP_VERSION; ?></strong></div>
            </div>
        </div>
    </div>
</div>

<script>
// ✅ Download Backup
function downloadBackup() {
    Swal.fire({
        title: 'Create Backup?',
        text: 'This will download the database backup file.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, download!',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#28a745'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Creating Backup...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            // Trigger download
            window.location.href = APP_URL + '/api/settings/backup.php?download=1';
            
            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Backup Started!',
                    text: 'Your download will begin shortly.',
                    timer: 2000,
                    showConfirmButton: false
                });
            }, 1500);
        }
    });
}

// ✅ Restore Form
$('#restoreForm').on('submit', function(e) {
    e.preventDefault();
    
    const fileInput = $('#backupFile')[0];
    if (!fileInput.files.length) {
        Swal.fire('Error', 'Please select a backup file', 'error');
        return;
    }
    
    const file = fileInput.files[0];
    
    Swal.fire({
        title: '⚠️ Restore Database?',
        html: `
            <p>This will <strong>overwrite</strong> all current data!</p>
            <p class="text-danger">File: <code>${file.name}</code></p>
            <p class="small">Make sure you have a backup before proceeding.</p>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, restore!',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData($('#restoreForm')[0]);
            
            Swal.fire({
                title: 'Restoring...',
                text: 'Please wait, do not close this page.',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            $.ajax({
                url: APP_URL + '/api/settings/restore.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        let extra = '';
                        if (response.errors && response.errors.length > 0) {
                            extra = `<br><br><small class="text-warning">${response.errors.length} statements had errors.</small>`;
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Restored!',
                            html: response.message + extra,
                            confirmButtonText: 'OK'
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.close();
                    let message = 'Restore failed';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) message = response.message;
                    } catch(e) {}
                    Swal.fire('Error (' + xhr.status + ')', message, 'error');
                }
            });
        }
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>