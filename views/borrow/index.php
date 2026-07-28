<?php
$page_title = 'Borrowing Management';
$active_page = 'borrow';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$borrowModel = new Borrow();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$filters = [
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

$borrowings = $borrowModel->getAll($limit, $offset, $filters);
$total = $borrowModel->getCount($filters);
$pagination = paginate($total, $page, $limit);

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Borrowing Management</h1>
    <div>
        <a href="<?= APP_URL ?>/views/borrow/issue.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Issue Book
        </a>
        <a href="<?= APP_URL ?>/views/borrow/return.php" class="btn btn-success">
            <i class="fas fa-undo me-2"></i>Return Book
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Borrowings</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search member or book..." value="<?= escape($filters['search'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="borrowed" <?= ($filters['status'] ?? '') == 'borrowed' ? 'selected' : '' ?>>Borrowed</option>
                    <option value="returned" <?= ($filters['status'] ?? '') == 'returned' ? 'selected' : '' ?>>Returned</option>
                    <option value="overdue" <?= ($filters['status'] ?? '') == 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    <option value="lost" <?= ($filters['status'] ?? '') == 'lost' ? 'selected' : '' ?>>Lost</option>
                    <option value="damaged" <?= ($filters['status'] ?? '') == 'damaged' ? 'selected' : '' ?>>Damaged</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?= APP_URL ?>/views/borrow/" class="btn btn-secondary w-100">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Borrowings Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Borrowings List (<?= number_format($pagination['total_items']) ?>)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="borrowTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Borrow Number</th>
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
                    <?php foreach ($borrowings as $borrow): ?>
                        <tr>
                            <td><?= $borrow['id'] ?></td>
                            <td><?= escape($borrow['borrow_number'] ?? 'N/A') ?></td>
                            <td><?= escape($borrow['member_name']) ?></td>
                            <td><?= escape($borrow['book_title']) ?></td>
                            <td><?= formatDate($borrow['borrow_date']) ?></td>
                            <td>
                                <?= formatDate($borrow['due_date']) ?>
                                <?php if ($borrow['status'] == 'borrowed' && strtotime($borrow['due_date']) < time()): ?>
                                    <span class="badge bg-danger">Overdue</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $borrow['return_date'] ? formatDate($borrow['return_date']) : '-' ?></td>
                            <td><?= getStatusBadge($borrow['status']) ?></td>
                            <td><?= formatCurrency($borrow['fine_amount']) ?></td>
                            <td>
                                <?php if ($borrow['status'] == 'borrowed' || $borrow['status'] == 'overdue'): ?>
                                    <a href="<?= APP_URL ?>/views/borrow/return.php?id=<?= $borrow['id'] ?>" class="btn btn-sm btn-success" title="Return">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                    <button class="btn btn-sm btn-info renew-book" data-id="<?= $borrow['id'] ?>" title="Renew">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= !$pagination['has_previous'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=1&<?= http_build_query(array_filter($filters)) ?>">First</a>
                    </li>
                    <li class="page-item <?= !$pagination['has_previous'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['previous_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">Previous</a>
                    </li>
                    <li class="page-item active">
                        <span class="page-link"><?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?></span>
                    </li>
                    <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['next_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">Next</a>
                    </li>
                    <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['last_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">Last</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    // Renew book
    $('.renew-book').click(function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Renew Book',
            text: "Are you sure you want to renew this book?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, renew it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?= APP_URL ?>/api/borrow/' + id + '/renew',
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
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>