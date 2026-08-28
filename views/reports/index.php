<?php
/**
 * Reports View
 */
$page_title = 'Reports';
$active_page = 'reports';

// ✅ Load required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

// ✅ Check login
require_login();

// ✅ Check permission
if (!has_permission('view_reports') && !is_admin()) {
    $_SESSION['flash_error'] = 'Access Denied. Only librarians and admins can view reports.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

// ✅ Get database connection
$db = Database::getInstance()->getConnection();

// ✅ Get statistics with error handling
$stats = [];

try {
    // Borrowing statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned,
            SUM(CASE WHEN status IN ('borrowed', 'overdue') THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue
        FROM borrowings
    ");
    $stats['borrowing'] = $stmt->fetch();

    // Fine statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected
        FROM fines
    ");
    $stats['fines'] = $stmt->fetch();

    // Category distribution
    $stmt = $db->query("
        SELECT 
            COALESCE(c.name, 'Uncategorized') as name, 
            COUNT(b.id) as count 
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        GROUP BY b.category_id
        ORDER BY count DESC
        LIMIT 10
    ");
    $categoryStats = $stmt->fetchAll();

    // Monthly borrowings
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(borrow_date, '%Y-%m') as month,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returns
        FROM borrowings
        WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(borrow_date, '%Y-%m')
        ORDER BY month ASC
    ");
    $monthlyStats = $stmt->fetchAll();

    // Member statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN m.is_verified = 1 THEN 1 ELSE 0 END) as verified,
            SUM(CASE WHEN m.membership_type = 'student' THEN 1 ELSE 0 END) as students,
            SUM(CASE WHEN m.membership_type = 'teacher' THEN 1 ELSE 0 END) as teachers,
            SUM(CASE WHEN m.membership_type = 'staff' THEN 1 ELSE 0 END) as staff
        FROM members m
    ");
    $stats['members'] = $stmt->fetch();

    // Book statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'available' AND available_copies > 0 THEN 1 ELSE 0 END) as available,
            SUM(CASE WHEN status = 'borrowed' OR borrowed_copies > 0 THEN 1 ELSE 0 END) as borrowed
        FROM books
    ");
    $stats['books'] = $stmt->fetch();

} catch (Exception $e) {
    error_log("Reports error: " . $e->getMessage());
    $stats['borrowing'] = ['total' => 0, 'returned' => 0, 'active' => 0, 'overdue' => 0];
    $stats['fines'] = ['total' => 0, 'pending' => 0, 'collected' => 0];
    $stats['members'] = ['total' => 0, 'verified' => 0, 'students' => 0, 'teachers' => 0, 'staff' => 0];
    $stats['books'] = ['total' => 0, 'available' => 0, 'borrowed' => 0];
    $categoryStats = [];
    $monthlyStats = [];
}

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
    </h1>
    <div>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print Report
        </button>
        <button class="btn btn-success" onclick="exportToCSV()">
            <i class="fas fa-file-csv me-2"></i>Export CSV
        </button>
        <button class="btn btn-info" onclick="location.reload()">
            <i class="fas fa-sync me-2"></i>Refresh
        </button>
    </div>
</div>

<!-- Summary Cards -->
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Borrowings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['total'] ?? 0); ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['returned'] ?? 0); ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['active'] ?? 0); ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['overdue'] ?? 0); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row">
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-chart-line me-2"></i>Monthly Borrowing Trends
                </h6>
            </div>
            <div class="card-body">
                <div class="chart-area" style="position: relative; height: 300px;">
                    <canvas id="borrowTrendChart"></canvas>
                </div>
                <?php if (empty($monthlyStats)): ?>
                    <p class="text-center text-muted mt-3">No borrowing data available for the past 12 months.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-pie-chart me-2"></i>Category Distribution
                </h6>
            </div>
            <div class="card-body">
                <div class="chart-pie" style="position: relative; height: 300px;">
                    <canvas id="categoryChart"></canvas>
                </div>
                <?php if (empty($categoryStats)): ?>
                    <p class="text-center text-muted mt-3">No category data available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Additional Statistics -->
<div class="row">
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-users me-2"></i>Member Statistics
                </h6>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr><th>Total Members</th><td class="text-end"><?php echo number_format($stats['members']['total'] ?? 0); ?></td></tr>
                    <tr><th>Verified</th><td class="text-end text-success"><?php echo number_format($stats['members']['verified'] ?? 0); ?></td></tr>
                    <tr><th>Students</th><td class="text-end text-primary"><?php echo number_format($stats['members']['students'] ?? 0); ?></td></tr>
                    <tr><th>Teachers</th><td class="text-end text-info"><?php echo number_format($stats['members']['teachers'] ?? 0); ?></td></tr>
                    <tr><th>Staff</th><td class="text-end text-secondary"><?php echo number_format($stats['members']['staff'] ?? 0); ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-book me-2"></i>Book Statistics
                </h6>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr><th>Total Books</th><td class="text-end"><?php echo number_format($stats['books']['total'] ?? 0); ?></td></tr>
                    <tr><th>Available</th><td class="text-end text-success"><?php echo number_format($stats['books']['available'] ?? 0); ?></td></tr>
                    <tr><th>Borrowed</th><td class="text-end text-warning"><?php echo number_format($stats['books']['borrowed'] ?? 0); ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-coins me-2"></i>Fine Summary
                </h6>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr><th>Total Fines</th><td class="text-end"><?php echo number_format($stats['fines']['total'] ?? 0); ?></td></tr>
                    <tr><th>Pending Fines</th><td class="text-end text-warning">$<?php echo number_format($stats['fines']['pending'] ?? 0, 2); ?></td></tr>
                    <tr><th>Collected Fines</th><td class="text-end text-success">$<?php echo number_format($stats['fines']['collected'] ?? 0, 2); ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Chart.js - Load BEFORE jQuery ready     -->
<!-- ========================================== -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"
        onerror="this.onerror=null; this.src='<?php echo APP_URL; ?>/assets/js/chart.min.js';">
</script>

<script>
// ============================================
// ✅ CHART DATA
// ============================================
const monthlyData = <?php echo json_encode($monthlyStats); ?>;
const categoryData = <?php echo json_encode($categoryStats); ?>;

console.log('📊 Monthly Data:', monthlyData);
console.log('📊 Category Data:', categoryData);

// ============================================
// ✅ INIT CHARTS - Use vanilla JS or jQuery
// ============================================
function initCharts() {
    console.log('📊 Initializing charts...');
    console.log('📊 Chart.js available:', typeof Chart !== 'undefined');
    
    if (typeof Chart === 'undefined') {
        console.error('❌ Chart.js not loaded!');
        document.querySelectorAll('.chart-area, .chart-pie').forEach(el => {
            el.innerHTML = '<p class="text-center text-danger mt-5">Chart.js failed to load. Please check your internet connection.</p>';
        });
        return;
    }

    try {
        // ==========================================
        // BORROWING TREND CHART
        // ==========================================
        const ctx1 = document.getElementById('borrowTrendChart');
        if (ctx1) {
            if (monthlyData && monthlyData.length > 0) {
                const labels = monthlyData.map(d => d.month);
                const borrowData = monthlyData.map(d => parseInt(d.total) || 0);
                const returnData = monthlyData.map(d => parseInt(d.returns) || 0);
                
                new Chart(ctx1, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [
                            {
                                label: 'Borrowings',
                                data: borrowData,
                                borderColor: '#4e73df',
                                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                                tension: 0.3,
                                fill: true,
                                pointBackgroundColor: '#4e73df',
                                pointRadius: 4
                            },
                            {
                                label: 'Returns',
                                data: returnData,
                                borderColor: '#1cc88a',
                                backgroundColor: 'rgba(28, 200, 138, 0.1)',
                                tension: 0.3,
                                fill: true,
                                pointBackgroundColor: '#1cc88a',
                                pointRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: { usePointStyle: true, padding: 15 }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 } }
                        }
                    }
                });
                console.log('✅ Borrowing trend chart created');
            } else {
                ctx1.parentElement.innerHTML = '<p class="text-center text-muted mt-3">No borrowing data available for the past 12 months.</p>';
            }
        }

        // ==========================================
        // CATEGORY CHART
        // ==========================================
        const ctx2 = document.getElementById('categoryChart');
        if (ctx2) {
            if (categoryData && categoryData.length > 0) {
                const colors = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796', '#6f42c1', '#fd7e14', '#20c997', '#d63384'];
                const labels = categoryData.map(d => d.name || 'Uncategorized');
                const data = categoryData.map(d => parseInt(d.count) || 0);
                
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: colors.slice(0, data.length),
                            hoverBackgroundColor: colors.slice(0, data.length),
                            hoverOffset: 10,
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    usePointStyle: true,
                                    padding: 10,
                                    boxWidth: 10,
                                    font: { size: 11 }
                                }
                            }
                        },
                        cutout: '70%'
                    }
                });
                console.log('✅ Category chart created');
            } else {
                ctx2.parentElement.innerHTML = '<p class="text-center text-muted mt-3">No category data available.</p>';
            }
        }
    } catch(e) {
        console.error('❌ Error creating charts:', e);
    }
}

// ============================================
// ✅ RUN WHEN PAGE LOADS (No jQuery needed)
// ============================================
// Method 1: Using DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('📊 DOM loaded, initializing charts...');
    setTimeout(initCharts, 300);
    setTimeout(initCharts, 1000);
});

// Method 2: Also try on window load
window.addEventListener('load', function() {
    console.log('📊 Window fully loaded, ensuring charts...');
    setTimeout(initCharts, 100);
});

// Method 3: Try immediately (in case scripts are already loaded)
if (document.readyState === 'complete' || document.readyState === 'interactive') {
    console.log('📊 Document already ready, initializing charts...');
    setTimeout(initCharts, 100);
}

// ============================================
// ✅ EXPORT TO CSV
// ============================================
function exportToCSV() {
    const rows = [];
    rows.push(['Library Report']);
    rows.push(['Generated:', new Date().toLocaleString()]);
    rows.push([]);
    rows.push(['Borrowing Summary']);
    rows.push(['Total Borrowings', '<?php echo $stats['borrowing']['total'] ?? 0; ?>']);
    rows.push(['Returned', '<?php echo $stats['borrowing']['returned'] ?? 0; ?>']);
    rows.push(['Active', '<?php echo $stats['borrowing']['active'] ?? 0; ?>']);
    rows.push(['Overdue', '<?php echo $stats['borrowing']['overdue'] ?? 0; ?>']);
    rows.push([]);
    rows.push(['Member Statistics']);
    rows.push(['Total Members', '<?php echo $stats['members']['total'] ?? 0; ?>']);
    rows.push(['Verified', '<?php echo $stats['members']['verified'] ?? 0; ?>']);
    rows.push(['Students', '<?php echo $stats['members']['students'] ?? 0; ?>']);
    rows.push(['Teachers', '<?php echo $stats['members']['teachers'] ?? 0; ?>']);
    rows.push(['Staff', '<?php echo $stats['members']['staff'] ?? 0; ?>']);
    rows.push([]);
    rows.push(['Book Statistics']);
    rows.push(['Total Books', '<?php echo $stats['books']['total'] ?? 0; ?>']);
    rows.push(['Available', '<?php echo $stats['books']['available'] ?? 0; ?>']);
    rows.push(['Borrowed', '<?php echo $stats['books']['borrowed'] ?? 0; ?>']);
    rows.push([]);
    rows.push(['Fine Summary']);
    rows.push(['Total Fines', '<?php echo $stats['fines']['total'] ?? 0; ?>']);
    rows.push(['Pending Fines', '<?php echo number_format($stats['fines']['pending'] ?? 0, 2); ?>']);
    rows.push(['Collected Fines', '<?php echo number_format($stats['fines']['collected'] ?? 0, 2); ?>']);

    let csv = rows.map(row => row.join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'library_report_' + new Date().toISOString().slice(0,10) + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>