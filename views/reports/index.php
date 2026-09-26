<?php
/**
 * Reports View — အပြည့်အစုံ
 */
$page_title = 'Reports';
$active_page = 'reports';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Report.php';

require_login();

if (!has_permission('view_reports') && !is_admin()) {
    $_SESSION['flash_error'] = 'Access Denied.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$reportModel = new Report();

// ✅ Get all stats
$stats = [
    'borrowing' => $reportModel->getBorrowingStats(),
    'fines' => $reportModel->getFineStats(),
    'members' => $reportModel->getMemberStats(),
    'books' => $reportModel->getBookStats(),
];

$categoryStats = $reportModel->getCategoryStats();
$monthlyStats = $reportModel->getMonthlyStats();
$topBooks = $reportModel->getTopBooks(10);
$topMembers = $reportModel->getTopMembers(10);
$overdueList = $reportModel->getOverdueList(20);

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
    </h1>
    <div>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print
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
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Borrowings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['total']); ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-book-open fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Returned</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['returned']); ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-check-circle fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Active</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['active']); ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-hand-holding fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Overdue</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['borrowing']['overdue']); ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i></div>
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
                <div style="position: relative; height: 300px;">
                    <canvas id="borrowTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-chart-pie me-2"></i>Category Distribution
                </h6>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 300px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Tables -->
<div class="row">
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-users me-2"></i>Member Statistics
                </h6>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered">
                    <tr><th>Total</th><td class="text-end"><?php echo number_format($stats['members']['total']); ?></td></tr>
                    <tr><th>Verified</th><td class="text-end text-success"><?php echo number_format($stats['members']['verified']); ?></td></tr>
                    <tr><th>Students</th><td class="text-end text-primary"><?php echo number_format($stats['members']['students']); ?></td></tr>
                    <tr><th>Teachers</th><td class="text-end text-info"><?php echo number_format($stats['members']['teachers']); ?></td></tr>
                    <tr><th>Staff</th><td class="text-end text-secondary"><?php echo number_format($stats['members']['staff']); ?></td></tr>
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
                <table class="table table-sm table-bordered">
                    <tr><th>Total Books</th><td class="text-end"><?php echo number_format($stats['books']['total']); ?></td></tr>
                    <tr><th>Total Copies</th><td class="text-end"><?php echo number_format($stats['books']['total_copies']); ?></td></tr>
                    <tr><th>Available</th><td class="text-end text-success"><?php echo number_format($stats['books']['available']); ?></td></tr>
                    <tr><th>Borrowed</th><td class="text-end text-warning"><?php echo number_format($stats['books']['borrowed']); ?></td></tr>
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
                <table class="table table-sm table-bordered">
                    <tr><th>Total Fines</th><td class="text-end"><?php echo number_format($stats['fines']['total']); ?></td></tr>
                    <tr><th>Pending</th><td class="text-end text-warning"><?php echo formatCurrency($stats['fines']['pending']); ?></td></tr>
                    <tr><th>Collected</th><td class="text-end text-success"><?php echo formatCurrency($stats['fines']['collected']); ?></td></tr>
                    <tr><th>Waived</th><td class="text-end text-secondary"><?php echo formatCurrency($stats['fines']['waived']); ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Top Books & Top Members -->
<div class="row">
    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-fire me-2"></i>Top Borrowed Books
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($topBooks)): ?>
                    <p class="text-muted text-center">No data</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Borrows</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topBooks as $i => $book): ?>
                                    <tr>
                                        <td><?php echo $i + 1; ?></td>
                                        <td>
                                            <a href="<?php echo APP_URL; ?>/views/books/view.php?id=<?php echo $book['id']; ?>">
                                                <?php echo htmlspecialchars($book['title']); ?>
                                            </a>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($book['author_name'] ?? '-'); ?></small></td>
                                        <td><span class="badge bg-primary"><?php echo $book['borrow_count']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-star me-2"></i>Top Active Members
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($topMembers)): ?>
                    <p class="text-muted text-center">No data</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Borrows</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topMembers as $i => $member): ?>
                                    <tr>
                                        <td><?php echo $i + 1; ?></td>
                                        <td>
                                            <a href="<?php echo APP_URL; ?>/views/members/view.php?id=<?php echo $member['id']; ?>">
                                                <?php echo htmlspecialchars($member['full_name']); ?>
                                            </a>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($member['membership_number']); ?></small>
                                        </td>
                                        <td><span class="badge bg-info"><?php echo ucfirst($member['membership_type']); ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $member['borrow_count']; ?></span></td>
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

<!-- Overdue List -->
<div class="row">
    <div class="col-12">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>Overdue Books
                </h6>
                <span class="badge bg-danger"><?php echo count($overdueList); ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($overdueList)): ?>
                    <p class="text-success text-center">
                        <i class="fas fa-check-circle me-2"></i>No overdue books
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Borrow #</th>
                                    <th>Member</th>
                                    <th>Book</th>
                                    <th>Due Date</th>
                                    <th>Days Overdue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overdueList as $o): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($o['borrow_number']); ?></code></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($o['member_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($o['membership_number']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($o['book_title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($o['due_date'])); ?></td>
                                        <td><span class="badge bg-danger"><?php echo $o['days_overdue']; ?> days</span></td>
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

<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<script>
// ✅ Chart Data
const monthlyData = <?php echo json_encode($monthlyStats); ?>;
const categoryData = <?php echo json_encode($categoryStats); ?>;

console.log('📊 Monthly:', monthlyData);
console.log('📊 Category:', categoryData);

// ✅ Init Charts
function initCharts() {
    if (typeof Chart === 'undefined') {
        console.error('❌ Chart.js not loaded!');
        return;
    }

    try {
        // Borrowing Trend
        const ctx1 = document.getElementById('borrowTrendChart');
        if (ctx1 && monthlyData.length > 0) {
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: monthlyData.map(d => d.month_label || d.month),
                    datasets: [
                        {
                            label: 'Borrowings',
                            data: monthlyData.map(d => parseInt(d.total) || 0),
                            borderColor: '#4e73df',
                            backgroundColor: 'rgba(78, 115, 223, 0.1)',
                            tension: 0.3,
                            fill: true,
                            pointBackgroundColor: '#4e73df',
                            pointRadius: 4
                        },
                        {
                            label: 'Returns',
                            data: monthlyData.map(d => parseInt(d.returns) || 0),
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
                        legend: { position: 'top', labels: { usePointStyle: true, padding: 15 } }
                    },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        } else if (ctx1) {
            ctx1.parentElement.innerHTML = '<p class="text-center text-muted mt-5">No data available</p>';
        }

        // Category Doughnut
        const ctx2 = document.getElementById('categoryChart');
        if (ctx2 && categoryData.length > 0) {
            const colors = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796', '#6f42c1', '#fd7e14', '#20c997', '#d63384'];
            new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: categoryData.map(d => d.name),
                    datasets: [{
                        data: categoryData.map(d => parseInt(d.count) || 0),
                        backgroundColor: colors.slice(0, categoryData.length),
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
                            labels: { usePointStyle: true, padding: 10, boxWidth: 10, font: { size: 11 } }
                        }
                    },
                    cutout: '70%'
                }
            });
        } else if (ctx2) {
            ctx2.parentElement.innerHTML = '<p class="text-center text-muted mt-5">No data available</p>';
        }
    } catch(e) {
        console.error('❌ Chart error:', e);
    }
}

// ✅ Run on load
document.addEventListener('DOMContentLoaded', () => setTimeout(initCharts, 300));
window.addEventListener('load', () => setTimeout(initCharts, 100));

// ✅ Export CSV
function exportToCSV() {
    const rows = [];
    rows.push(['Library Report']);
    rows.push(['Generated:', new Date().toLocaleString()]);
    rows.push([]);
    rows.push(['Borrowing Summary']);
    rows.push(['Total', '<?php echo $stats['borrowing']['total']; ?>']);
    rows.push(['Returned', '<?php echo $stats['borrowing']['returned']; ?>']);
    rows.push(['Active', '<?php echo $stats['borrowing']['active']; ?>']);
    rows.push(['Overdue', '<?php echo $stats['borrowing']['overdue']; ?>']);
    rows.push([]);
    rows.push(['Top Books']);
    rows.push(['Title', 'Author', 'Borrows']);
    <?php foreach ($topBooks as $b): ?>
    rows.push(['<?php echo addslashes($b['title']); ?>', '<?php echo addslashes($b['author_name'] ?? ''); ?>', '<?php echo $b['borrow_count']; ?>']);
    <?php endforeach; ?>
    rows.push([]);
    rows.push(['Top Members']);
    rows.push(['Name', 'Membership', 'Borrows']);
    <?php foreach ($topMembers as $m): ?>
    rows.push(['<?php echo addslashes($m['full_name']); ?>', '<?php echo $m['membership_number']; ?>', '<?php echo $m['borrow_count']; ?>']);
    <?php endforeach; ?>

    const csv = rows.map(row => row.join(',')).join('\n');
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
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