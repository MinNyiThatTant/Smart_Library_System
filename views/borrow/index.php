<?php
/**
 * Borrowing Management View
 */
$page_title = 'Borrowing Management';
$active_page = 'borrow';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Member.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to access borrowing management.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$borrowModel = new Borrow();
$bookModel = new Book();
$memberModel = new Member();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$filters = [
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? '',
    'member_id' => $_GET['member_id'] ?? '',
    'book_id' => $_GET['book_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? ''
];

$borrowings = $borrowModel->getAll($limit, $offset, $filters);
$total = $borrowModel->getCount($filters);
$pagination = paginate($total, $page, $limit);

$stats = $borrowModel->getStatistics();

$members = $memberModel->getAll();
$books = $bookModel->getAll();

$isLibrarian = has_role('librarian') || has_role('admin') || has_role('super_admin');

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-hand-holding me-2"></i>Borrowing Management
    </h1>
    <div>
        <a href="<?php echo APP_URL; ?>/views/borrow/issue.php" class="btn btn-success">
            <i class="fas fa-plus me-2"></i>Issue Book
        </a>
        <a href="<?php echo APP_URL; ?>/views/borrow/return.php" class="btn btn-warning">
            <i class="fas fa-undo me-2"></i>Return Book
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Borrowings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['total_borrowings'] ?? 0); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-book-open fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Returned</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['total_returns'] ?? 0); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Active Borrowings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['active_borrowings'] ?? 0); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Overdue</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['overdue_count'] ?? 0); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Borrowings</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <input type="text" class="form-control" name="search" placeholder="Search..." 
                       value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="borrowed" <?php echo ($filters['status'] ?? '') == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                    <option value="returned" <?php echo ($filters['status'] ?? '') == 'returned' ? 'selected' : ''; ?>>Returned</option>
                    <option value="overdue" <?php echo ($filters['status'] ?? '') == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                    <option value="renewed" <?php echo ($filters['status'] ?? '') == 'renewed' ? 'selected' : ''; ?>>Renewed</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_from" value="<?php echo $filters['date_from'] ?? ''; ?>" placeholder="From">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_to" value="<?php echo $filters['date_to'] ?? ''; ?>" placeholder="To">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?php echo APP_URL; ?>/views/borrow/" class="btn btn-secondary w-100">
                    <i class="fas fa-undo me-1"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Borrowings Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Borrowings List (<?php echo number_format($total); ?>)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover datatable" id="borrowTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Borrow No</th>
                        <th>Member</th>
                        <th>Book</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                        <th>Fine</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($borrowings)): ?>
                        <?php foreach ($borrowings as $index => $borrow): ?>
                            <?php
                            // ✅ Dynamic display status
                            $displayStatus = $borrow['status'];
                            if ($displayStatus === 'borrowed' 
                                && !empty($borrow['due_date']) 
                                && strtotime($borrow['due_date']) < time()
                                && empty($borrow['actual_return_date'])) {
                                $displayStatus = 'overdue';
                            }
                            ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <code><?php echo htmlspecialchars($borrow['borrow_number'] ?? 'N/A'); ?></code>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($borrow['member_name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($borrow['membership_number'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($borrow['book_title']); ?></strong>
                                    <br>
                                    <small class="text-muted">Copy: <?php echo htmlspecialchars($borrow['copy_number'] ?? ''); ?></small>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($borrow['due_date'])); ?>
                                    <?php if ($borrow['is_overdue'] ?? 0): ?>
                                        <br>
                                        <span class="badge bg-danger"><?php echo $borrow['days_overdue']; ?> days overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $borrow['return_date'] ? date('M d, Y', strtotime($borrow['return_date'])) : '<span class="text-muted">-</span>'; ?>
                                </td>
                                <td><?php echo getStatusBadge($displayStatus); ?></td>
                                <td>
                                    <?php if ($borrow['fine_amount'] > 0): ?>
                                        <span class="text-danger"><?php echo formatCurrency($borrow['fine_amount']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($borrow['status'] != 'returned'): ?>
                                            <a href="<?php echo APP_URL; ?>/views/borrow/return.php?id=<?php echo $borrow['id']; ?>" 
                                               class="btn btn-success" title="Return">
                                                <i class="fas fa-undo"></i>
                                            </a>
                                            <?php if ($displayStatus !== 'overdue'): ?>
                                                <button class="btn btn-info renew-book" 
                                                        data-id="<?php echo $borrow['id']; ?>" 
                                                        title="Renew">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <a href="<?php echo APP_URL; ?>/views/borrow/view.php?id=<?php echo $borrow['id']; ?>" 
                                           class="btn btn-info" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                <i class="fas fa-hand-holding fa-2x d-block mb-2"></i>
                                No borrowing records found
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
    // ✅ Renew book
    $('.renew-book').click(function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Renew Book',
            text: 'Are you sure you want to renew this book?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, renew it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: APP_URL + '/api/borrow/' + id + '/renew',
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Renewed!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to renew book'
                        });
                    }
                });
            }
        });
    });
    
    // ✅ DataTable
    if ($.fn.DataTable) {
        $('#borrowTable').DataTable({
            pageLength: 25,
            order: [[4, 'desc']],
            columnDefs: [
                { orderable: false, targets: [0, 9] }
            ],
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "No entries found",
                infoFiltered: "(filtered from _MAX_ total entries)",
                zeroRecords: "No matching records found"
            }
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>