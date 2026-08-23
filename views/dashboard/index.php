<?php
/**
 * Dashboard View - Fixed Version
 */
$page_title = 'Dashboard';
$active_page = 'dashboard';

// ✅ IMPORTANT: Include database and models here
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

// ✅ Now we can use Database class
$db = Database::getInstance()->getConnection();

// Get basic stats with error handling
$stats = [];

try {
    // Total books
    $stmt = $db->query("SELECT COUNT(*) as total FROM books");
    $result = $stmt->fetch();
    $stats['total_books'] = $result['total'] ?? 0;

    // Available books
    $stmt = $db->query("SELECT COUNT(*) as total FROM books WHERE status = 'available' AND available_copies > 0");
    $result = $stmt->fetch();
    $stats['available_books'] = $result['total'] ?? 0;

    // Total members
    $stmt = $db->query("SELECT COUNT(*) as total FROM members WHERE is_verified = 1");
    $result = $stmt->fetch();
    $stats['total_members'] = $result['total'] ?? 0;

    // Active borrowings
    $stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE status IN ('borrowed', 'overdue')");
    $result = $stmt->fetch();
    $stats['active_borrowings'] = $result['total'] ?? 0;

    // Overdue borrowings
    $stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE due_date < CURDATE() AND status IN ('borrowed', 'overdue')");
    $result = $stmt->fetch();
    $stats['overdue_borrowings'] = $result['total'] ?? 0;

    // Recent activities
    $stmt = $db->query("
        SELECT al.*, u.full_name 
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $activities = $stmt->fetchAll();
} catch (Exception $e) {
    $stats = [
        'total_books' => 0,
        'available_books' => 0,
        'total_members' => 0,
        'active_borrowings' => 0,
        'overdue_borrowings' => 0
    ];
    $activities = [];
    error_log("Dashboard stats error: " . $e->getMessage());
}

// Start output buffering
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

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Available Books</div>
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

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Members</div>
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

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Active Borrowings</div>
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
</div>

<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Overdue Books</div>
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

    <div class="col-xl-9 col-md-6 mb-4">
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
                                        <td><strong><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?></strong></td>
                                        <td><span class="badge bg-info"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                                        <td><?php echo htmlspecialchars($activity['description'] ?? ''); ?></td>
                                        <td><small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?></small></td>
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
require_once __DIR__ . '/../layouts/main.php';
?>