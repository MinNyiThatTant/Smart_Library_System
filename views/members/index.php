<?php

/**
 * Members Management
 */
$page_title = 'Members';
$active_page = 'members';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ✅ Include models
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/User.php';

// ✅ Check login and permission
require_login();

// ✅ Only admins and librarians can access members
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to access members management.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$memberModel = new Member();
$userModel = new User();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// ✅ Get search query from URL
$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'membership_type' => $_GET['membership_type'] ?? '',
    'is_verified' => isset($_GET['is_verified']) && $_GET['is_verified'] !== '' ? (int)$_GET['is_verified'] : null,
    'department' => $_GET['department'] ?? ''
];

$members = $memberModel->getAll($limit, $offset, $filters);
$total = $memberModel->getCount($filters);
$pagination = paginate($total, $page, $limit);

$isAdmin = has_role('admin') || has_role('super_admin');
$isLibrarian = has_role('librarian');

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Member Management</h1>
    <div>
        <?php if ($isLibrarian || $isAdmin): ?>
            <a href="<?php echo APP_URL; ?>/views/auth/register.php" class="btn btn-primary">
                <i class="fas fa-user-plus me-2"></i>Register New Member
            </a>
        <?php endif; ?>
        <button class="btn btn-success" onclick="window.location.href='<?php echo APP_URL; ?>/views/members/export.php'">
            <i class="fas fa-file-export me-2"></i>Export
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Members</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search members..."
                    value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="membership_type">
                    <option value="">All Types</option>
                    <option value="student" <?php echo ($filters['membership_type'] ?? '') == 'student' ? 'selected' : ''; ?>>Student</option>
                    <option value="teacher" <?php echo ($filters['membership_type'] ?? '') == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                    <option value="staff" <?php echo ($filters['membership_type'] ?? '') == 'staff' ? 'selected' : ''; ?>>Staff</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="is_verified">
                    <option value="">All Status</option>
                    <option value="1" <?php echo ($filters['is_verified'] ?? '') === '1' ? 'selected' : ''; ?>>Verified</option>
                    <option value="0" <?php echo ($filters['is_verified'] ?? '') === '0' ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Search
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?php echo APP_URL; ?>/views/members/" class="btn btn-secondary w-100">
                    <i class="fas fa-undo me-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- ✅ Show search result count -->
        <?php if (!empty($filters['search'])): ?>
            <div class="mt-2 text-muted small">
                <i class="fas fa-search me-1"></i>
                Showing results for: <strong>"<?php echo htmlspecialchars($filters['search']); ?>"</strong>
                (<?php echo number_format($total); ?> found)
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Members Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Members List (<?php echo number_format($total); ?>)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover datatable" id="membersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Membership</th>
                        <th>Type</th>
                        <th>Department</th>
                        <th>RFID</th>
                        <th>Borrowed</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($members)): ?>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td><?php echo $member['id']; ?></td>
                                <td>
                                    <?php if ($member['profile_image']): ?>
                                        <img src="<?php echo APP_URL; ?>/<?php echo $member['profile_image']; ?>"
                                            alt="Profile" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">
                                    <?php else: ?>
                                        <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center"
                                            style="width:40px;height:40px;font-size:16px;">
                                            <?php echo strtoupper(substr($member['full_name'] ?? 'U', 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($member['full_name'] ?? 'Unknown'); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($member['email'] ?? ''); ?></small>
                                </td>
                                <td><code><?php echo htmlspecialchars($member['membership_number'] ?? ''); ?></code></td>
                                <td><?php echo ucfirst($member['membership_type'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($member['department'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($member['rfid_card_number']): ?>
                                        <code><?php echo htmlspecialchars($member['rfid_card_number']); ?></code>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $member['current_borrowed'] ?? 0; ?> / <?php echo $member['borrow_limit'] ?? 5; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($member['is_verified'] ?? 0): ?>
                                        <span class="badge bg-success">Verified</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php endif; ?>
                                    <?php if ($member['is_active'] ?? 1): ?>
                                        <span class="badge bg-secondary">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo APP_URL; ?>/views/members/view.php?id=<?php echo $member['id']; ?>"
                                            class="btn btn-outline-info" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (has_role('librarian') || has_role('admin') || has_role('super_admin')): ?>
                                            <a href="<?php echo APP_URL; ?>/views/members/edit.php?id=<?php echo $member['id']; ?>"
                                                class="btn btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-outline-danger delete-member"
                                                data-id="<?php echo $member['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($member['full_name'] ?? 'Unknown'); ?>"
                                                title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                <i class="fas fa-users fa-2x d-block mb-2"></i>
                                No members found
                                <?php if (!empty($filters['search'])): ?>
                                    <br>
                                    <small>Try a different search term</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo !$pagination['has_previous'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=1&<?php echo http_build_query(array_filter($filters)); ?>">First</a>
                    </li>
                    <li class="page-item <?php echo !$pagination['has_previous'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['previous_page']; ?>&<?php echo http_build_query(array_filter($filters)); ?>">Previous</a>
                    </li>
                    <li class="page-item active">
                        <span class="page-link"><?php echo $pagination['current_page']; ?> of <?php echo $pagination['total_pages']; ?></span>
                    </li>
                    <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['next_page']; ?>&<?php echo http_build_query(array_filter($filters)); ?>">Next</a>
                    </li>
                    <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['last_page']; ?>&<?php echo http_build_query(array_filter($filters)); ?>">Last</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
    $(document).ready(function() {
        // ✅ Delete member - Single script only
        // ✅ Delete member
        $('.delete-member').click(function() {
            const id = $(this).data('id');
            const name = $(this).data('name');

            Swal.fire({
                title: 'Are you sure?',
                text: `Delete member "${name}"? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // ✅ Show loading
                    Swal.fire({
                        title: 'Deleting...',
                        text: 'Please wait...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: APP_URL + '/api/members/' + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message || 'Delete failed'
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            console.error('❌ Delete error:', xhr);
                            let message = 'Failed to delete member';
                            try {
                                const response = JSON.parse(xhr.responseText);
                                if (response.message) {
                                    message = response.message;
                                }
                            } catch (e) {}
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: message
                            });
                        }
                    });
                }
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>