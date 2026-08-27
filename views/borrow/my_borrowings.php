<?php
/**
 * My Borrowings - User's borrowed books
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Member.php';


$page_title = 'My Borrowings';
$active_page = 'my_borrowings';

require_login();

// ✅ Get current user's member record
$memberModel = new Member();
$member = $memberModel->getByUserId($_SESSION['user_id']);

if (!$member) {
    $_SESSION['flash_error'] = 'Member record not found. Please contact librarian.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$borrowModel = new Borrow();

// ✅ Get borrowings for this member
$borrowings = $borrowModel->getMemberBorrowings($member['id']);
$activeBorrowings = array_filter($borrowings, function($b) {
    return in_array($b['status'], ['borrowed', 'overdue']);
});
$historyBorrowings = array_filter($borrowings, function($b) {
    return in_array($b['status'], ['returned', 'renewed']);
});

ob_start();
?>

<!-- Display borrowings -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-hand-holding me-2"></i>My Borrowings
        </h1>
        <span class="badge bg-primary"><?php echo count($activeBorrowings); ?> Active</span>
    </div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
    <?php endif; ?>

    <!-- Active Borrowings -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-clock me-2"></i>Currently Borrowed
            </h6>
        </div>
        <div class="card-body">
            <?php if (count($activeBorrowings) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Copy</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Days Left</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeBorrowings as $borrow): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($borrow['book_title']); ?></strong>
                                        <br>
                                        <small class="text-muted">ISBN: <?php echo htmlspecialchars($borrow['isbn'] ?? 'N/A'); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($borrow['copy_number'] ?? $borrow['copy_barcode'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('d M Y', strtotime($borrow['borrow_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($borrow['due_date'])); ?></td>
                                    <td>
                                        <?php if ($borrow['status'] === 'overdue'): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Borrowed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $daysLeft = daysBetween(date('Y-m-d'), $borrow['due_date']);
                                        if ($daysLeft < 0): ?>
                                            <span class="text-danger"><?php echo abs($daysLeft); ?> days overdue</span>
                                        <?php else: ?>
                                            <span class="text-success"><?php echo $daysLeft; ?> days left</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                    <p class="text-muted">You don't have any active borrowings.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Borrowing History -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-history me-2"></i>Borrowing History
            </h6>
        </div>
        <div class="card-body">
            <?php if (count($historyBorrowings) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Borrow Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historyBorrowings as $borrow): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($borrow['book_title']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($borrow['borrow_date'])); ?></td>
                                    <td><?php echo $borrow['return_date'] ? date('d M Y', strtotime($borrow['return_date'])) : '-'; ?></td>
                                    <td>
                                        <span class="badge bg-secondary">Returned</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <p class="text-muted">No borrowing history.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>