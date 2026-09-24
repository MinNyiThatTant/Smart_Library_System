<?php
/**
 * Manage Departments — Add, Edit, Delete
 */
$page_title = 'Manage Departments';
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
// ✅ Handle Add
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_department'])) {
    if (verify_csrf()) {
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (!empty($name)) {
            try {
                // ✅ Duplicate check — case-insensitive
                $checkStmt = $db->prepare("
                    SELECT id, name FROM departments 
                    WHERE LOWER(TRIM(name)) = LOWER(TRIM(?))
                ");
                $checkStmt->execute([$name]);
                $existing = $checkStmt->fetch();
                
                if ($existing) {
                    $_SESSION['flash_error'] = "Department \"{$existing['name']}\" already exists.";
                } else {
                    $stmt = $db->prepare("INSERT INTO departments (name, code, description) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $code, $description]);
                    $_SESSION['flash_success'] = 'Department added successfully.';
                }
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $_SESSION['flash_error'] = "Department \"{$name}\" already exists.";
                } else {
                    $_SESSION['flash_error'] = 'Failed to add department. Please try again.';
                    error_log("Department add error: " . $e->getMessage());
                }
            }
        } else {
            $_SESSION['flash_error'] = 'Department name is required.';
        }
        header('Location: ' . APP_URL . '/views/settings/departments.php');
        exit;
    }
}

// ============================================
// ✅ Handle Edit
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_department'])) {
    if (verify_csrf()) {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        if ($id && !empty($name)) {
            try {
                // ✅ Duplicate check (တခြား ID နဲ့)
                $checkStmt = $db->prepare("
                    SELECT id FROM departments 
                    WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND id != ?
                ");
                $checkStmt->execute([$name, $id]);
                
                if ($checkStmt->fetch()) {
                    $_SESSION['flash_error'] = "Department \"{$name}\" already exists.";
                } else {
                    // ✅ မူရင်း name ကို ယူ (users ရဲ့ department update အတွက်)
                    $oldStmt = $db->prepare("SELECT name FROM departments WHERE id = ?");
                    $oldStmt->execute([$id]);
                    $oldDept = $oldStmt->fetch();
                    
                    $stmt = $db->prepare("
                        UPDATE departments 
                        SET name = ?, code = ?, description = ?, status = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $code, $description, $status, $id]);
                    
                    // ✅ Users ရဲ့ department ကို update
                    if ($oldDept && $oldDept['name'] !== $name) {
                        $stmt = $db->prepare("UPDATE users SET department = ? WHERE department = ?");
                        $stmt->execute([$name, $oldDept['name']]);
                    }
                    
                    $_SESSION['flash_success'] = 'Department updated successfully.';
                }
            } catch (Exception $e) {
                $_SESSION['flash_error'] = 'Failed to update department.';
                error_log("Department update error: " . $e->getMessage());
            }
        } else {
            $_SESSION['flash_error'] = 'Invalid department data.';
        }
        header('Location: ' . APP_URL . '/views/settings/departments.php');
        exit;
    }
}

// ============================================
// ✅ Handle Delete
// ============================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    if ($id) {
        try {
            // ✅ Department ရဲ့ name ကို အရင်ယူ
            $stmt = $db->prepare("SELECT name FROM departments WHERE id = ?");
            $stmt->execute([$id]);
            $dept = $stmt->fetch();
            
            if ($dept) {
                // ✅ Users ရဲ့ department ကို NULL လုပ်
                $stmt = $db->prepare("UPDATE users SET department = NULL WHERE department = ?");
                $stmt->execute([$dept['name']]);
                
                // ✅ ပြီးမှ department ဖျက်
                $stmt = $db->prepare("DELETE FROM departments WHERE id = ?");
                $stmt->execute([$id]);
                
                $_SESSION['flash_success'] = 'Department deleted successfully.';
            } else {
                $_SESSION['flash_error'] = 'Department not found.';
            }
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to delete department.';
            error_log("Department delete error: " . $e->getMessage());
        }
    }
    header('Location: ' . APP_URL . '/views/settings/departments.php');
    exit;
}

// ============================================
// ✅ Get all departments
// ============================================
$stmt = $db->query("SELECT * FROM departments ORDER BY name");
$departments = $stmt->fetchAll();

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3"><i class="fas fa-building me-2"></i>Manage Departments</h1>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Back
        </a>
    </div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Add New Department -->
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-plus me-2"></i>Add New Department</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="add_department" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" 
                                   placeholder="e.g., Computer Science" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code</label>
                            <input type="text" name="code" class="form-control" 
                                   placeholder="e.g., CS">
                            <small class="text-muted">Short code (optional)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2" 
                                      placeholder="Department description..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-1"></i>Add Department
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Departments List -->
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-list me-2"></i>Departments 
                        <span class="badge bg-primary"><?php echo count($departments); ?></span>
                    </h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="departmentsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($departments)): ?>
                                    <?php foreach ($departments as $dept): ?>
                                        <tr>
                                            <td><?php echo $dept['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                                            <td>
                                                <?php if (!empty($dept['code'])): ?>
                                                    <code><?php echo htmlspecialchars($dept['code']); ?></code>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $dept['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($dept['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <!-- ✅ Edit Button -->
                                                    <button class="btn btn-primary edit-dept-btn"
                                                        data-id="<?php echo $dept['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($dept['name'], ENT_QUOTES); ?>"
                                                        data-code="<?php echo htmlspecialchars($dept['code'] ?? '', ENT_QUOTES); ?>"
                                                        data-description="<?php echo htmlspecialchars($dept['description'] ?? '', ENT_QUOTES); ?>"
                                                        data-status="<?php echo $dept['status']; ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editDepartmentModal"
                                                        title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <!-- ✅ Delete Button -->
                                                    <a href="?delete=<?php echo $dept['id']; ?>" 
                                                       class="btn btn-danger"
                                                       onclick="return confirm('Delete department <?php echo htmlspecialchars($dept['name'], ENT_QUOTES); ?>?\n\nUsers with this department will have it cleared.');"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="fas fa-building fa-2x d-block mb-2"></i>
                                            No departments found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Edit Department Modal                   -->
<!-- ========================================== -->
<div class="modal fade" id="editDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>Edit Department
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editDepartmentForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="edit_department" value="1">
                <input type="hidden" name="id" id="editDeptId">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editDeptName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" id="editDeptCode" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="editDeptDescription" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="editDeptStatus" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // ✅ DataTable
    if ($.fn.DataTable) {
        $('#departmentsTable').DataTable({
            pageLength: 25,
            order: [[1, 'asc']],
            columnDefs: [{ orderable: false, targets: [4] }],
            language: {
                search: "Search:",
                zeroRecords: "No departments found",
                processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
            }
        });
    }

    // ✅ Edit button
    $(document).on('click', '.edit-dept-btn', function() {
        $('#editDeptId').val($(this).data('id'));
        $('#editDeptName').val($(this).data('name'));
        $('#editDeptCode').val($(this).data('code'));
        $('#editDeptDescription').val($(this).data('description'));
        $('#editDeptStatus').val($(this).data('status'));
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>