<?php
/**
 * Dashboard View - Role-Based
 */
$page_title = 'Dashboard';
$active_page = 'dashboard';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

$db = Database::getInstance()->getConnection();
$userId = get_user_id();
$userRole = get_user_role();

$stats = [];
$activities = [];

try {
    if (is_admin()) {
        $stmt = $db->query("SELECT COUNT(*) as total FROM books");
        $stats['total_books'] = $stmt->fetch()['total'] ?? 0;

        $stmt = $db->query("SELECT COUNT(*) as total FROM books WHERE status = 'available' AND available_copies > 0");
        $stats['available_books'] = $stmt->fetch()['total'] ?? 0;

        $stmt = $db->query("SELECT COUNT(*) as total FROM members WHERE is_verified = 1");
        $stats['total_members'] = $stmt->fetch()['total'] ?? 0;

        $stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE status IN ('borrowed', 'overdue')");
        $stats['active_borrowings'] = $stmt->fetch()['total'] ?? 0;

        $stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE due_date < CURDATE() AND status IN ('borrowed', 'overdue')");
        $stats['overdue_borrowings'] = $stmt->fetch()['total'] ?? 0;

        $stmt = $db->query("
            SELECT al.*, u.full_name 
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT 10
        ");
        $activities = $stmt->fetchAll();
        
    } else {
        $stmt = $db->prepare("SELECT id FROM members WHERE user_id = ?");
        $stmt->execute([$userId]);
        $member = $stmt->fetch();
        $memberId = $member['id'] ?? 0;

        if ($memberId) {
            $stmt = $db->query("SELECT COUNT(*) as total FROM books");
            $stats['total_books'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->prepare("
                SELECT COUNT(*) as total 
                FROM borrowings 
                WHERE member_id = ? AND status IN ('borrowed', 'overdue')
            ");
            $stmt->execute([$memberId]);
            $stats['my_borrowings'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->prepare("
                SELECT COUNT(*) as total 
                FROM borrowings 
                WHERE member_id = ? AND due_date < CURDATE() AND status IN ('borrowed', 'overdue')
            ");
            $stmt->execute([$memberId]);
            $stats['my_overdue'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->prepare("
                SELECT SUM(amount) as total 
                FROM fines 
                WHERE member_id = ? AND status = 'pending'
            ");
            $stmt->execute([$memberId]);
            $stats['my_fines'] = $stmt->fetch()['total'] ?? 0;
        }
    }
} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

$baseUrl = APP_URL;


// ✅ Auto check overdue (once per day)
require_once __DIR__ . '/../../includes/notifications.php';

$lastCheck = $_SESSION['last_overdue_check'] ?? 0;
if (time() - $lastCheck > 86400) {  // 24 hours
    try {
        check_overdue_notifications();
        check_due_soon_notifications();
    } catch (Exception $e) {
        error_log("Overdue check error: " . $e->getMessage());
    }
    $_SESSION['last_overdue_check'] = time();
}


ob_start();
?>

<?php if (is_admin()): ?>
    <!-- ========================================== -->
    <!-- ✅ Admin Dashboard - 5 Cards in One Row   -->
    <!-- ========================================== -->
    <div class="row g-3 mb-4">
        
        <!-- Total Books -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Books
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['total_books'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Available Books -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Available Books
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['available_books'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Members -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Members
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['total_members'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Borrowings -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Active Borrowings
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['active_borrowings'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ✅ Overdue Books (အပေါ်တန်းမှာ ပါ) -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Overdue Books
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['overdue_borrowings'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-clock me-2"></i>Recent Activities
                    </h6>
                    <span class="badge bg-primary"><?php echo count($activities); ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($activities)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                            <p>No recent activities</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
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
                                                <i class="fas fa-user-circle text-primary me-1"></i>
                                                <strong><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo htmlspecialchars($activity['action']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($activity['description'] ?? ''); ?></td>
                                            <td>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?>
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

<?php else: ?>
    <!-- ========================================== -->
    <!-- ✅ Teacher/Student Dashboard - 4 Cards    -->
    <!-- ========================================== -->
    <div class="row g-3 mb-4">
        
        <!-- Available Books -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Available Books
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['total_books'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Borrowings -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                My Borrowings
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['my_borrowings'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Overdue -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Overdue
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['my_overdue'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Fines -->
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Fines
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo formatCurrency($stats['my_fines']); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-coins fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <a href="<?php echo APP_URL; ?>/views/books/index.php" 
                               class="btn btn-primary w-100 py-3">
                                <i class="fas fa-search fa-2x d-block mb-2"></i>
                                Browse Books
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="<?php echo APP_URL; ?>/views/borrow/my_borrowings.php" 
                               class="btn btn-success w-100 py-3">
                                <i class="fas fa-hand-holding fa-2x d-block mb-2"></i>
                                My Borrowings
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="<?php echo APP_URL; ?>/views/profile/index.php" 
                               class="btn btn-info w-100 py-3">
                                <i class="fas fa-user fa-2x d-block mb-2"></i>
                                My Profile
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>