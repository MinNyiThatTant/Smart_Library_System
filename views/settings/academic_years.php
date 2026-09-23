<?php
/**
 * Manage Academic Years
 */
$page_title = 'Manage Academic Years';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();
require_role('admin');

$db = Database::getInstance()->getConnection();

// ============================================
// Handle Add
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_year'])) {
    if (verify_csrf()) {
        $startYear = (int)($_POST['start_year'] ?? 0);
        $endYear = $startYear + 1;
        $yearLabel = $startYear . '-' . $endYear;
        $isCurrent = isset($_POST['is_current']) ? 1 : 0;
        
        if ($startYear >= 2000 && $startYear <= 2100) {
            try {
                // If is_current, unset others
                if ($isCurrent) {
                    $db->exec("UPDATE academic_years SET is_current = 0");
                }
                
                $stmt = $db->prepare("
                    INSERT INTO academic_years (year_label, start_year, end_year, is_current) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$yearLabel, $startYear, $endYear, $isCurrent]);
                $_SESSION['flash_success'] = "Academic year '$yearLabel' added successfully";
            } catch (Exception $e) {
                $_SESSION['flash_error'] = 'Failed: ' . $e->getMessage();
            }
        } else {
            $_SESSION['flash_error'] = 'Invalid year';
        }
        header('Location: ' . APP_URL . '/views/settings/academic_years.php');
        exit;
    }
}

// ============================================
// Handle Delete
// ============================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM academic_years WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = 'Academic year deleted';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Failed: ' . $e->getMessage();
    }
    header('Location: ' . APP_URL . '/views/settings/academic_years.php');
    exit;
}

// ============================================
// Handle Toggle Status
// ============================================
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    try {
        $stmt = $db->prepare("
            UPDATE academic_years 
            SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END 
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = 'Status updated';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Failed: ' . $e->getMessage();
    }
    header('Location: ' . APP_URL . '/views/settings/academic_years.php');
    exit;
}

// ============================================
// Handle Set Current
// ============================================
if (isset($_GET['set_current'])) {
    $id = (int)$_GET['set_current'];
    try {
        $db->exec("UPDATE academic_years SET is_current = 0");
        $stmt = $db->prepare("UPDATE academic_years SET is_current = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = 'Current academic year updated';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Failed: ' . $e->getMessage();
    }
    header('Location: ' . APP_URL . '/views/settings/academic_years.php');
    exit;
}

// Get all academic years
$stmt = $db->query("SELECT * FROM academic_years ORDER BY start_year DESC");
$years = $stmt->fetchAll();

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3"><i class="fas fa-calendar-alt me-2"></i>Manage Academic Years</h1>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Back to Settings
        </a>
    </div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Add Form -->
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-plus me-1"></i>Add Academic Year</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="add_year" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Start Year <span class="text-danger">*</span></label>
                            <input type="number" name="start_year" class="form-control" 
                                   min="2000" max="2100" required
                                   value="<?php echo date('Y'); ?>"
                                   placeholder="e.g., 2028">
                            <small class="text-muted">
                                End year will be auto-set (Start Year + 1)
                            </small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Preview</label>
                            <div class="form-control bg-light" id="yearPreview">
                                <?php echo date('Y'); ?>-<?php echo date('Y') + 1; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_current" class="form-check-input" id="isCurrent">
                            <label class="form-check-label" for="isCurrent">
                                Set as Current Academic Year
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-1"></i>Add Academic Year
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header">
                    <h6 class="mb-0">Academic Years (<?php echo count($years); ?>)</h6>
                </div>
                <div class="card-body">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Year</th>
                                <th>Status</th>
                                <th>Current</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($years)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No academic years found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($years as $year): ?>
                                    <tr>
                                        <td><?php echo $year['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($year['year_label']); ?></strong>
                                        </td>
                                        <td>
                                            <a href="?toggle=<?php echo $year['id']; ?>" 
                                               class="badge bg-<?php echo $year['status'] === 'active' ? 'success' : 'secondary'; ?> text-decoration-none">
                                                <?php echo ucfirst($year['status']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($year['is_current']): ?>
                                                <span class="badge bg-primary">
                                                    <i class="fas fa-star me-1"></i>Current
                                                </span>
                                            <?php else: ?>
                                                <a href="?set_current=<?php echo $year['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary"
                                                   title="Set as current">
                                                    Set Current
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="?delete=<?php echo $year['id']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete academic year <?php echo htmlspecialchars($year['year_label']); ?>?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#start_year, input[name="start_year"]').on('input', function() {
        const start = parseInt($(this).val()) || 0;
        const end = start + 1;
        $('#yearPreview').text(start + '-' + end);
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>