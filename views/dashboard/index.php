<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files from root
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

// Check if logged in
if (!is_logged_in()) {
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}

$page_title = 'Dashboard';
$active_page = 'dashboard';

// Get database connection
$db = Database::getInstance()->getConnection();

// Get basic stats
$stats = [];

// Total books
$stmt = $db->query("SELECT COUNT(*) as total FROM books");
$stats['total_books'] = $stmt->fetch()['total'] ?? 0;

// Available books
$stmt = $db->query("SELECT COUNT(*) as total FROM books WHERE status = 'available' AND available_copies > 0");
$stats['available_books'] = $stmt->fetch()['total'] ?? 0;

// Total members
$stmt = $db->query("SELECT COUNT(*) as total FROM members WHERE is_verified = 1");
$stats['total_members'] = $stmt->fetch()['total'] ?? 0;

// Active borrowings
$stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE status IN ('borrowed', 'overdue')");
$stats['active_borrowings'] = $stmt->fetch()['total'] ?? 0;

// Overdue borrowings
$stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE due_date < CURDATE() AND status IN ('borrowed', 'overdue')");
$stats['overdue_borrowings'] = $stmt->fetch()['total'] ?? 0;

// Recent activities
$stmt = $db->query("
    SELECT al.*, u.full_name 
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 10
");
$activities = $stmt->fetchAll();

// Overdue books list
$stmt = $db->query("
    SELECT b.*, u.full_name as member_name, bk.title as book_title,
           DATEDIFF(CURDATE(), b.due_date) as days_overdue
    FROM borrowings b
    INNER JOIN members m ON b.member_id = m.id
    INNER JOIN users u ON m.user_id = u.id
    INNER JOIN books bk ON b.book_id = bk.id
    WHERE b.due_date < CURDATE() AND b.status IN ('borrowed', 'overdue')
    ORDER BY b.due_date ASC
    LIMIT 5
");
$overdueBooks = $stmt->fetchAll();

// Popular books
$stmt = $db->query("
    SELECT bk.id, bk.title, COUNT(b.id) as borrow_count
    FROM books bk
    LEFT JOIN borrowings b ON bk.id = b.book_id
    GROUP BY bk.id, bk.title
    ORDER BY borrow_count DESC
    LIMIT 5
");
$popularBooks = $stmt->fetchAll();

ob_start();
?>

<div class="row">
    <!-- Statistics Cards -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Books</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($stats['total_books'] ?? 0) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-book fa-2x text-gray-300"></i>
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
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Available Books</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($stats['available_books'] ?? 0) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-book-open fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Active Members</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($stats['total_members'] ?? 0) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($stats['active_borrowings'] ?? 0) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Overdue Books -->
    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Overdue Books (<?= number_format($stats['overdue_borrowings'] ?? 0) ?>)
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($overdueBooks)): ?>
                    <p class="text-center text-success my-3">
                        <i class="fas fa-check-circle fa-2x mb-2 d-block"></i>
                        No overdue books
                    </p>
                <?php else: ?>
                    <?php foreach ($overdueBooks as $book): ?>
                        <div class="list-group-item list-group-item-action mb-2 rounded">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?= htmlspecialchars($book['book_title']) ?></h6>
                                <span class="badge bg-danger"><?= $book['days_overdue'] ?> days overdue</span>
                            </div>
                            <p class="mb-1 small text-muted">
                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($book['member_name']) ?>
                            </p>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>Due: <?= date('M d, Y', strtotime($book['due_date'])) ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Popular Books -->
    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-fire me-2"></i>Popular Books
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($popularBooks)): ?>
                    <p class="text-center text-muted my-3">No data available</p>
                <?php else: ?>
                    <?php foreach ($popularBooks as $book): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center mb-2 rounded">
                            <?= htmlspecialchars($book['title']) ?>
                            <span class="badge bg-primary rounded-pill">
                                <i class="fas fa-book-open me-1"></i><?= $book['borrow_count'] ?? 0 ?> borrows
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Activities -->
    <div class="col-md-12">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-clock me-2"></i>Recent Activities
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($activities)): ?>
                    <p class="text-center text-muted my-3">No recent activities</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($activity['full_name'] ?? 'System') ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?= htmlspecialchars($activity['action']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($activity['description'] ?? '') ?></td>
                                        <td>
                                            <small class="text-muted">
                                                <?= date('M d, Y h:i A', strtotime($activity['created_at'])) ?>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../views/layouts/main.php';
?>