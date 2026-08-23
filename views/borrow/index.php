<?php
/**
 * Borrowing List View
 */
$page_title = 'Borrowing Management';
$active_page = 'borrow';

require_once __DIR__ . '/../../includes/auth.php';

// $breadcrumb = [
//     ['label' => 'Borrowing']
// ];


if (!is_admin()) {
    $_SESSION['flash_error'] = 'Access Denied. Only librarians can access this page.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

ob_start();
?>

<div class="card shadow">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Borrowing Records</h6>
        <div>
            <?php if (has_role('librarian')): ?>
                <a href="<?php echo APP_URL; ?>/views/borrow/issue.php" class="btn btn-success btn-sm">
                    <i class="fas fa-plus me-1"></i> Issue Book
                </a>
                <button class="btn btn-info btn-sm" onclick="window.location.href='<?php echo APP_URL; ?>/views/borrow/return.php'">
                    <i class="fas fa-undo me-1"></i> Return Book
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search..." 
                       value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="borrowed" <?php echo ($filters['status'] ?? '') == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                    <option value="returned" <?php echo ($filters['status'] ?? '') == 'returned' ? 'selected' : ''; ?>>Returned</option>
                    <option value="overdue" <?php echo ($filters['status'] ?? '') == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                    <option value="renewed" <?php echo ($filters['status'] ?? '') == 'renewed' ? 'selected' : ''; ?>>Renewed</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" value="<?php echo $filters['date_from'] ?? ''; ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" value="<?php echo $filters['date_to'] ?? ''; ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-1"></i> Filter
                </button>
                <a href="<?php echo APP_URL; ?>/views/borrow/index.php" class="btn btn-secondary">
                    <i class="fas fa-undo me-1"></i> Reset
                </a>
            </div>
        </form>

        <!-- Borrowings Table -->
        <div class="table-responsive">
            <table class="table table-hover datatable" id="borrowTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Borrow Number</th>
                        <th>Member</th>
                        <th>Book</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($borrowings)): ?>
                        <?php foreach ($borrowings as $index => $borrow): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><code><?php echo htmlspecialchars($borrow['borrow_number'] ?? 'N/A'); ?></code></td>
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
                                <td><?php echo formatDate($borrow['borrow_date']); ?></td>
                                <td>
                                    <?php echo formatDate($borrow['due_date']); ?>
                                    <?php if ($borrow['status'] != 'returned' && isOverdue($borrow['due_date'])): ?>
                                        <br><span class="badge bg-danger">Overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $borrow['return_date'] ? formatDate($borrow['return_date']) : '-'; ?></td>
                                <td><?php echo getStatusBadge($borrow['status']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo APP_URL; ?>/views/borrow/view.php?id=<?php echo $borrow['id']; ?>" 
                                           class="btn btn-outline-info" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (has_role('librarian') && $borrow['status'] != 'returned'): ?>
                                            <a href="<?php echo APP_URL; ?>/views/borrow/return.php?id=<?php echo $borrow['id']; ?>" 
                                               class="btn btn-outline-success" title="Return">
                                                <i class="fas fa-undo"></i>
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/views/borrow/renew.php?id=<?php echo $borrow['id']; ?>" 
                                               class="btn btn-outline-primary" title="Renew">
                                                <i class="fas fa-sync"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">No borrowing records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo !$pagination['has_previous'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['previous_page']; ?>&<?php echo http_build_query($filters); ?>">
                            Previous
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($filters); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['next_page']; ?>&<?php echo http_build_query($filters); ?>">
                            Next
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#borrowTable').DataTable({
        pageLength: 25,
        order: [[4, 'desc']],
        columnDefs: [
            { orderable: false, targets: [0, 8] }
        ]
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>