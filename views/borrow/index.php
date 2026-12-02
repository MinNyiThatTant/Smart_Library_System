<?php
/**
 * Borrowing Management View - Server-side DataTable
 */
$page_title = 'Borrowing Management';
$active_page = 'borrow';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to access borrowing management.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$borrowModel = new Borrow();

// Only stats for cards (no list query here)
$stats = $borrowModel->getStatistics();

$isLibrarian = has_role('librarian') || has_role('admin') || has_role('super_admin');

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-hand-holding me-2"></i>Borrowing Management
    </h1>
    <div>
        <a href="<?php echo APP_URL; ?>/views/borrow/issue.php" class="btn btn-success">
            <i class="fas fa-plus me-2"></i>Issue Book
        </a>
        <a href="<?php echo APP_URL; ?>/views/borrow/return.php" class="btn btn-warning">
            <i class="fas fa-undo me-2"></i>Return Book
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Borrowings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['total_borrowings'] ?? 0); ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['total_returns'] ?? 0); ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['active_borrowings'] ?? 0); ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['overdue_count'] ?? 0); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Borrowings</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3" id="filterForm">
            <div class="col-md-2">
                <input type="text" class="form-control" name="search" placeholder="Search...">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="borrowed">Borrowed</option>
                    <option value="returned">Returned</option>
                    <option value="overdue">Overdue</option>
                    <option value="renewed">Renewed</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_from" placeholder="From">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_to" placeholder="To">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-2">
                <button type="button" id="resetFilter" class="btn btn-secondary w-100">
                    <i class="fas fa-undo me-1"></i>Reset
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Borrowings Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Borrowings List</h6>
        <span class="badge bg-primary" id="borrowCount">0</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="borrowTable" width="100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Borrow No</th>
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
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const table = $('#borrowTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: APP_URL + '/api/borrow/datatable.php',
            type: 'GET',
            data: function(d) {
                d.search_filter = $('input[name="search"]').val();
                d.status = $('select[name="status"]').val();
                d.date_from = $('input[name="date_from"]').val();
                d.date_to = $('input[name="date_to"]').val();
            },
            dataSrc: function(json) {
                $('#borrowCount').text(json.recordsFiltered || 0);
                return json.data;
            },
            error: function(xhr, error, code) {
                console.error('DataTable AJAX Error:', xhr.responseText);
            }
        },
        columns: [
            { 
                data: null, 
                orderable: false, 
                searchable: false,
                render: function(d, t, r, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            { data: 'borrow_number', render: d => `<code>${d || 'N/A'}</code>` },
            { data: 'member_name', render: (d,t,r) => `<strong>${d || ''}</strong><br><small class="text-muted">${r.membership_number || ''}</small>` },
            { data: 'book_title', render: (d,t,r) => `<strong>${d || ''}</strong><br><small class="text-muted">Copy: ${r.copy_number || ''}</small>` },
            { data: 'borrow_date', render: d => formatDate(d) },
            { 
                data: 'due_date', 
                render: (d,t,r) => {
                    let html = formatDate(d);
                    if (r.is_overdue == 1 && r.days_overdue > 0) {
                        html += `<br><span class="badge bg-danger">${r.days_overdue} days overdue</span>`;
                    }
                    return html;
                }
            },
            { data: 'return_date', render: d => d ? formatDate(d) : '<span class="text-muted">-</span>' },
            { data: 'status', render: (d,t,r) => getBorrowStatusBadge(d, r) },
                        { 
                data: 'calculated_fine', // take fine from API (calculated dynamically)
                render: (d, t, r) => {
                    let fine = parseFloat(d || 0);
                    if (fine > 0) {
                        // show red color if Overdue 
                        return `<span class="text-danger fw-bold">${formatCurrency(fine)}</span>`;
                    }
                    return '<span class="text-muted">-</span>';
                }
            },
            { 
                data: null, 
                orderable: false, 
                searchable: false,
                render: (d,t,r) => {
                    let html = '<div class="btn-group btn-group-sm">';
                    if (r.status != 'returned') {
                        html += `<a href="${APP_URL}/views/borrow/return.php?id=${r.id}" class="btn btn-success" title="Return"><i class="fas fa-undo"></i></a>`;
                        if (r.status !== 'overdue') {
                            html += `<button class="btn btn-info renew-book" data-id="${r.id}" title="Renew"><i class="fas fa-sync-alt"></i></button>`;
                        }
                    }
                    // html += `<a href="${APP_URL}/views/borrow/view.php?id=${r.id}" class="btn btn-info" title="View"><i class="fas fa-eye"></i></a></div>`;
                    return html;
                }
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[4, 'desc']],
        language: {
            search: "Search:",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>',
            zeroRecords: "No borrowing records found",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries",
            infoFiltered: "(filtered from _MAX_ total entries)",
            lengthMenu: "Show _MENU_ entries"
        }
    });
    
    // Filter form submit
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
    
    // Reset button
    $('#resetFilter').on('click', function() {
        $('#filterForm')[0].reset();
        table.ajax.reload();
    });
    
    // Renew book (delegated event)
    $(document).on('click', '.renew-book', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Renew Book',
            text: 'Are you sure you want to renew this book?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, renew it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: APP_URL + '/api/borrow/renew.php?id=' + id,
                    method: 'POST',
                    data: { _method: 'PUT', csrf_token: CSRF_TOKEN },
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({ 
                                icon: 'success', 
                                title: 'Renewed!', 
                                text: response.message, 
                                timer: 1500, 
                                showConfirmButton: false 
                            }).then(() => table.ajax.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                        }
                    },
                    error: function() {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to renew book' });
                    }
                });
            }
        });
    });
    
    // Helper functions
    function formatDate(d) {
        if (!d) return '-';
        const date = new Date(d);
        if (isNaN(date.getTime())) return d;
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }
    
    function formatCurrency(amount) {
    if (!amount || amount == 0) return '-';
    const num = parseFloat(amount);
    if (isNaN(num)) return '-';
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(num) + ' ကျပ်';
}
    
    function getBorrowStatusBadge(status, row) {
        let displayStatus = status;
        if ((status === 'borrowed' || status === 'renewed') && row.is_overdue == 1) {
            displayStatus = 'overdue';
}
        const badges = {
            'borrowed': '<span class="badge bg-warning">Borrowed</span>',
            'returned': '<span class="badge bg-success">Returned</span>',
            'overdue': '<span class="badge bg-danger">Overdue</span>',
            'renewed': '<span class="badge bg-info">Renewed</span>',
            'lost': '<span class="badge bg-dark">Lost</span>',
            'damaged': '<span class="badge bg-secondary">Damaged</span>'
        };
        return badges[displayStatus] || `<span class="badge bg-secondary">${displayStatus}</span>`;
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>