<?php
/**
 * Members Management - Server-side DataTable
 */
$page_title = 'Members';
$active_page = 'members';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/User.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to access members management.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$isAdmin = has_role('admin') || has_role('super_admin');
$isLibrarian = has_role('librarian');

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Member Management</h1>
    <div>
        <?php if ($isLibrarian || $isAdmin): ?>
            <a href="<?php echo APP_URL; ?>/views/auth/register.php" class="btn btn-primary">
                <i class="fas fa-user-plus me-2"></i>Register New Member
            </a>
        <?php endif; ?>
        <a href="<?php echo APP_URL; ?>/views/members/export.php" class="btn btn-success">
            <i class="fas fa-file-export me-2"></i>Export
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Members</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3" id="filterForm">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search members...">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="membership_type">
                    <option value="">All Types</option>
                    <option value="student">Student</option>
                    <option value="teacher">Teacher/Staff</option>
                    <!-- <option value="staff">Staff</option> -->
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="is_verified">
                    <option value="">All Status</option>
                    <option value="1">Verified</option>
                    <option value="0">Pending</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Search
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

<!-- Members Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Members List</h6>
        <span class="badge bg-primary" id="membersCount">0</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="membersTable" width="100%">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Membership</th>
                        <th>Type</th>
                        <th>Department</th>
                        <th>RFID</th>
                        <th>Borrowed</th>
                        <th>Status</th>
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
    const table = $('#membersTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: APP_URL + '/api/members/datatable.php',
            type: 'GET',
            data: function(d) {
                d.search_filter = $('input[name="search"]').val();
                d.membership_type = $('select[name="membership_type"]').val();
                d.is_verified = $('select[name="is_verified"]').val();
            },
            dataSrc: function(json) {
                $('#membersCount').text(json.recordsFiltered || 0);
                return json.data;
            },
            error: function(xhr, error, code) {
                console.error('DataTable AJAX Error:', xhr.responseText);
            }
        },
        columns: [
            { 
        data: null,                  // ✅ data မလိုဘူး
        orderable: false,            // ✅ Sort မလုပ်နိုင်
        searchable: false,           // ✅ Search မလုပ်နိုင်
        render: function(data, type, row, meta) {
            // ✅ Row number — current page + offset
            return meta.row + meta.settings._iDisplayStart + 1;
        }
    },
            { 
                data: 'profile_image', 
                orderable: false,
                searchable: false,
                render: function(d, t, r) {
                    if (d) {
                        return `<img src="${APP_URL}/${d}" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">`;
                    }
                    const initial = (r.full_name || 'U').charAt(0).toUpperCase();
                    return `<div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;font-size:16px;">${initial}</div>`;
                }
            },
            { 
                data: 'full_name', 
                render: (d,t,r) => `<strong>${escapeHtml(d) || 'Unknown'}</strong><br><small class="text-muted">${escapeHtml(r.email) || ''}</small>` 
            },
            { data: 'membership_number', render: d => `<code>${escapeHtml(d) || ''}</code>` },
            { data: 'membership_type', render: d => capitalize(d) },
            { data: 'department', defaultContent: 'N/A' },
            { 
                data: 'rfid_card_number', 
                render: d => d ? `<code>${escapeHtml(d)}</code>` : '<span class="text-muted">Not assigned</span>' 
            },
            { 
                data: 'current_borrowed', 
                render: (d,t,r) => `<span class="badge bg-info">${d || 0} / ${r.borrow_limit || 5}</span>` 
            },
            { 
                data: 'is_verified', 
                render: function(d, t, r) {
                    let html = d == 1 ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-warning">Pending</span>';
                    html += ' ' + (r.is_active == 1 ? '<span class="badge bg-secondary">Active</span>' : '<span class="badge bg-danger">Inactive</span>');
                    return html;
                }
            },
            { 
    data: null, 
    orderable: false, 
    searchable: false,
    render: function(d, t, r) {
        let html = '<div class="btn-group btn-group-sm">';
        
        // ✅ View — အားလုံး
        html += `<a href="${APP_URL}/views/members/view.php?id=${r.id}" class="btn btn-outline-info" title="View"><i class="fas fa-eye"></i></a>`;
        
        // ✅ Edit — Permission ရှိရင်
        if (<?php echo has_permission('edit_member') ? 'true' : 'false'; ?>) {
            html += `<a href="${APP_URL}/views/members/edit.php?id=${r.id}" class="btn btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>`;
        }
        
        // ✅ Delete — Permission ရှိရင်
        if (<?php echo has_permission('delete_member') ? 'true' : 'false'; ?>) {
            html += `<button class="btn btn-outline-danger delete-member" data-id="${r.id}" data-name="${escapeHtml(r.full_name)}" title="Delete"><i class="fas fa-trash"></i></button>`;
        }
        
        html += '</div>';
        return html;
    }
}
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[0, 'desc']],
        language: {
            search: "Search:",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>',
            zeroRecords: "No members found",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries",
            infoFiltered: "(filtered from _MAX_ total entries)",
            lengthMenu: "Show _MENU_ entries"
        }
    });
    
    // ✅ Filter form submit
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
    
    // ✅ Reset button
    $('#resetFilter').on('click', function() {
        $('#filterForm')[0].reset();
        table.ajax.reload();
    });
    
    // ✅ Delete member (delegated event)
    $(document).on('click', '.delete-member', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        Swal.fire({
            title: 'Are you sure?',
            text: `Delete member "${name}"? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });
                
                $.ajax({
    url: APP_URL + '/api/members/index.php?id=' + id,
    method: 'POST',
    data: { 
        _method: 'DELETE', 
        csrf_token: CSRF_TOKEN 
    },
    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    success: function(response) {
                        Swal.close();
                        if (response.success) {
                            Swal.fire({ 
                                icon: 'success', 
                                title: 'Deleted!', 
                                text: response.message, 
                                timer: 1500, 
                                showConfirmButton: false 
                            }).then(() => table.ajax.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error!', text: response.message || 'Delete failed' });
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        console.error('❌ Delete error:', xhr);
                        let message = 'Failed to delete member';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) message = response.message;
                        } catch (e) {}
                        Swal.fire({ icon: 'error', title: 'Error!', text: message });
                    }
                });
            }
        });
    });
    
    // ✅ Helper functions
    function capitalize(s) { 
        return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; 
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>