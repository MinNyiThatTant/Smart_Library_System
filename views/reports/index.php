<?php
/**
 * Reports View
 */
$page_title = 'Reports';
$active_page = 'reports';

require_once __DIR__ . '/../../includes/auth.php';
require_login();

$db = Database::getInstance()->getConnection();

// Get statistics
$stats = [];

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
    SELECT c.name, COUNT(b.id) as count 
    FROM categories c
    LEFT JOIN books b ON c.id = b.category_id
    GROUP BY c.id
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

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Reports & Analytics</h1>
    <div>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print Report
        </button>
        <button class="btn btn-success" onclick="exportToCSV()">
            <i class="fas fa-file-csv me-2"></i>Export CSV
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
                <h6 class="m-0 font-weight-bold text-primary">Monthly Borrowing Trends</h6>
            </div>
            <div class="card-body">
                <div class="chart-area">
                    <canvas id="borrowTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Category Distribution</h6>
            </div>
            <div class="card-body">
                <div class="chart-pie">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Reports -->
<div class="row">
    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Fine Summary</h6>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th>Total Fines</th>
                        <td><?php echo number_format($stats['fines']['total'] ?? 0); ?></td>
                    </tr>
                    <tr>
                        <th>Pending Fines</th>
                        <td class="text-warning"><?php echo number_format($stats['fines']['pending'] ?? 0, 2); ?></td>
                    </tr>
                    <tr>
                        <th>Collected Fines</th>
                        <td class="text-success"><?php echo number_format($stats['fines']['collected'] ?? 0, 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Top Categories</h6>
            </div>
            <div class="card-body">
                <?php if (empty($categoryStats)): ?>
                    <p class="text-center text-muted">No data available</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach (array_slice($categoryStats, 0, 5) as $cat): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($cat['name'] ?? 'Uncategorized'); ?>
                                <span class="badge bg-primary rounded-pill"><?php echo $cat['count']; ?> books</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Chart data
const monthlyData = <?php echo json_encode($monthlyStats); ?>;
const categoryData = <?php echo json_encode($categoryStats); ?>;

$(document).ready(function() {
    // Borrowing trend chart
    const ctx1 = document.getElementById('borrowTrendChart');
    if (ctx1 && monthlyData.length > 0) {
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: monthlyData.map(d => d.month),
                datasets: [
                    {
                        label: 'Borrowings',
                        data: monthlyData.map(d => d.total),
                        borderColor: '#4e73df',
                        backgroundColor: 'rgba(78, 115, 223, 0.1)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Returns',
                        data: monthlyData.map(d => d.returns || 0),
                        borderColor: '#1cc88a',
                        backgroundColor: 'rgba(28, 200, 138, 0.1)',
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // Category chart
    const ctx2 = document.getElementById('categoryChart');
    if (ctx2 && categoryData.length > 0) {
        const colors = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796', '#6f42c1'];
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: categoryData.map(d => d.name || 'Uncategorized'),
                datasets: [{
                    data: categoryData.map(d => d.count || 0),
                    backgroundColor: colors.slice(0, categoryData.length),
                    hoverBackgroundColor: colors.slice(0, categoryData.length)
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
});

function exportToCSV() {
    // Collect all table data and export
    const rows = [];
    rows.push(['Report Generated', new Date().toLocaleString()]);
    rows.push([]);
    rows.push(['Borrowing Summary']);
    rows.push(['Total', '<?php echo $stats['borrowing']['total'] ?? 0; ?>']);
    rows.push(['Returned', '<?php echo $stats['borrowing']['returned'] ?? 0; ?>']);
    rows.push(['Active', '<?php echo $stats['borrowing']['active'] ?? 0; ?>']);
    rows.push(['Overdue', '<?php echo $stats['borrowing']['overdue'] ?? 0; ?>']);
    rows.push([]);
    rows.push(['Fine Summary']);
    rows.push(['Total Fines', '<?php echo $stats['fines']['total'] ?? 0; ?>']);
    rows.push(['Pending', '<?php echo number_format($stats['fines']['pending'] ?? 0, 2); ?>']);
    rows.push(['Collected', '<?php echo number_format($stats['fines']['collected'] ?? 0, 2); ?>']);

    let csv = rows.map(row => row.join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'library_report_' + new Date().toISOString().slice(0,10) + '.csv';
    link.click();
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>