<?php
/**
 * My Borrowings - For Teacher and Student only
 */
$page_title = 'My Borrowings';
$active_page = 'my_borrowings';

// ✅ Require login and normal user
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// ✅ Only teacher and student can access this page
if (!is_normal_user()) {
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = get_user_id();

// Get member ID from user ID
$stmt = $db->prepare("SELECT id FROM members WHERE user_id = ?");
$stmt->execute([$userId]);
$member = $stmt->fetch();

if (!$member) {
    $_SESSION['flash_error'] = 'Member record not found. Please contact librarian.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$memberId = $member['id'];

// Get current borrowings
$stmt = $db->prepare("
    SELECT b.*, bk.title as book_title, bk.isbn, bk.barcode, bk.cover_image,
           bc.copy_number, bc.barcode as copy_barcode,
           DATEDIFF(CURDATE(), b.due_date) as days_overdue,
           CASE 
               WHEN b.due_date < CURDATE() AND b.status = 'borrowed' THEN 1 
               ELSE 0 
           END as is_overdue
    FROM borrowings b
    INNER JOIN books bk ON b.book_id = bk.id
    INNER JOIN book_copies bc ON b.book_copy_id = bc.id
    WHERE b.member_id = ?
    ORDER BY b.created_at DESC
");

$stmt->execute([$memberId]);
$borrowings = $stmt->fetchAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-hand-holding me-2"></i>My Borrowings
    </h1>
    <div>
        <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-primary">
            <i class="fas fa-search me-2"></i>Browse Books
        </a>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">My Borrowing History</h6>
    </div>
    <div class="card-body">
        <?php if (empty($borrowings)): ?>
            <div class="text-center py-5">
                <i class="fas fa-book-open fa-4x text-muted mb-3"></i>
                <h5>No borrowing records found</h5>
                <p class="text-muted">You haven't borrowed any books yet.</p>
                <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Browse Books
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book</th>
                            <th>Copy</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Fine</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($borrowings as $index => $borrow): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($borrow['cover_image']): ?>
                                            <img src="<?php echo APP_URL; ?>/<?php echo $borrow['cover_image']; ?>" 
                                                 alt="Cover" style="width:40px;height:55px;object-fit:cover;border-radius:4px;margin-right:10px;">
                                        <?php else: ?>
                                            <div class="bg-secondary text-white text-center" 
                                                 style="width:40px;height:55px;border-radius:4px;margin-right:10px;display:flex;align-items:center;justify-content:center;font-size:10px;">
                                                No Cover
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($borrow['book_title']); ?></strong>
                                            <br>
                                            <small class="text-muted">ISBN: <?php echo htmlspecialchars($borrow['isbn'] ?? 'N/A'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code><?php echo htmlspecialchars($borrow['copy_number'] ?? 'N/A'); ?></code>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($borrow['copy_barcode'] ?? ''); ?></small>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($borrow['due_date'])); ?>
                                    <?php if ($borrow['is_overdue']): ?>
                                        <br>
                                        <span class="badge bg-danger">
                                            <?php echo $borrow['days_overdue']; ?> days overdue
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($borrow['return_date']): ?>
                                        <?php echo date('M d, Y', strtotime($borrow['return_date'])); ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Not returned</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getStatusBadge($borrow['status']); ?></td>
                                <td>
                                    <?php if ($borrow['fine_amount'] > 0): ?>
                                        <span class="text-danger"><?php echo formatCurrency($borrow['fine_amount']); ?></span>
                                        <?php if ($borrow['status'] == 'returned' && $borrow['is_paid']): ?>
                                            <br><span class="badge bg-success">Paid</span>
                                        <?php elseif ($borrow['status'] == 'returned' && !$borrow['is_paid']): ?>
                                            <br><span class="badge bg-warning">Unpaid</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>