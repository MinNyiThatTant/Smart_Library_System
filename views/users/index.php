<?php
/**
 * User Management — Admin/Super Admin only
 */
$page_title = 'User Management';
$active_page = 'users';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/User.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to manage users.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$userModel = new User();
$roleCounts = $userModel->getRoleCounts();

// Get departments for filter
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $stmt->fetchAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-users-cog me-2"></i>User Management
    </h1>
    <div>
        <button class="btn btn-primary" onclick="showAddUser()">
            <i class="fas fa-plus me-2"></i>Add User
        </button>
        <a href="<?php echo APP_URL; ?>/views/dashboard/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<!-- ✅ Statistics Cards -->
<div class="row g-3 mb-4">
    <?php 
    $totalUsers = 0;
    foreach ($roleCounts as $rc) { $totalUsers += $rc['count']; }
    ?>
    <div class="col-xl col-md-6 col-sm-6">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Users</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($totalUsers); ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-users fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <?php foreach ($roleCounts as $rc): ?>
        <?php
        $roleColors = [
            'super_admin' => 'danger',
            'admin' => 'primary',
            'librarian' => 'info',
            'teacher' => 'success',
            'student' => 'warning',
            'guest' => 'secondary'
        ];
        $color = $roleColors[$rc['role']] ?? 'secondary';
        ?>
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card border-left-<?php echo $color; ?> shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-<?php echo $color; ?> text-uppercase mb-1">
                                <?php echo ucfirst(str_replace('_', ' ', $rc['role'])); ?>
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $rc['count']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Users</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3" id="filterForm">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search name, username, email...">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="role">
                    <option value="">All Roles</option>
                    <option value="super_admin">Super Admin</option>
                    <option value="admin">Admin</option>
                    <option value="librarian">Librarian</option>
                    <option value="teacher">Teacher</option>
                    <option value="student">Student</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="department">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept['department']); ?>">
                            <?php echo htmlspecialchars($dept['department']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="is_active">
                    <option value="">All Status</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-1">
                <button type="button" id="resetFilter" class="btn btn-secondary w-100" title="Reset">
                    <i class="fas fa-undo"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Users List</h6>
        <span class="badge bg-primary" id="usersCount">0</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="usersTable" width="100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">
                    <i class="fas fa-user-plus me-2"></i>Add User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" id="userId">
                    
                    <h6 class="text-primary mb-3">Account Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="userUsername" required>
                            <small class="text-muted" id="usernameHint">Min 3 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="userEmail" required>
                        </div>
                    </div>
                    
                    <div class="row" id="passwordRow">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="userPassword" value="12345">
                            <small class="text-muted">Default: 12345 (Min 5 characters)</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="userRole" required>
                                <option value="">-- Select Role --</option>
                                <option value="student">Student</option>
                                <option value="teacher">Teacher</option>
                                <option value="librarian">Librarian</option>
                                <option value="admin">Admin</option>
                                <?php if (has_role('super_admin')): ?>
                                    <option value="super_admin">Super Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="text-primary mb-3">Personal Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="userFullName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="userPhone">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" class="form-control" id="userDepartment">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" id="userGender">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" id="userDob">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" id="userAddress" rows="2"></textarea>
                        </div>
                    </div>
                    
                    <!-- Student Specific -->
                    <div id="studentFields" style="display:none;">
                        <hr>
                        <h6 class="text-success mb-3">Student Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Student ID</label>
                                <input type="text" class="form-control" id="userStudentId">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Academic Year</label>
                                <input type="text" class="form-control" id="userAcademicYear" placeholder="e.g., 2026-2027">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Class Year</label>
                                <input type="text" class="form-control" id="userClassYear" placeholder="e.g., V-CEIT">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Roll Number</label>
                                <input type="text" class="form-control" id="userRollNumber" placeholder="e.g., V-CEIT-1">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Staff/Teacher Specific -->
                    <div id="staffFields" style="display:none;">
                        <hr>
                        <h6 class="text-info mb-3">Staff Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Position</label>
                                <input type="text" class="form-control" id="userPosition" placeholder="e.g., Lecturer">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Staff ID</label>
                                <input type="text" class="form-control" id="userStaffId">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Started Date</label>
                                <input type="date" class="form-control" id="userStartedDate">
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="userIsActive" checked>
                        <label class="form-check-label" for="userIsActive">
                            <strong>Active Account</strong>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fas fa-key me-2"></i>Reset Password
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="resetPasswordForm">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" id="resetUserId">
                    
                    <div class="alert alert-info">
                        <strong>User:</strong> <span id="resetUserName"></span>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="resetNewPassword" 
                                   value="12345" required minlength="5">
                            <button class="btn btn-outline-secondary" type="button" onclick="generatePassword()">
                                <i class="fas fa-random"></i>
                            </button>
                        </div>
                        <small class="text-muted">Minimum 5 characters</small>
                    </div>
                    
                    <div class="alert alert-warning small">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        User will need to use the new password on next login.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key me-2"></i>Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // ✅ DataTable
    const table = $('#usersTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: APP_URL + '/api/users/datatable.php',
            type: 'GET',
            data: function(d) {
                d.search_filter = $('input[name="search"]').val();
                d.role = $('select[name="role"]').val();
                d.department = $('select[name="department"]').val();
                d.is_active = $('select[name="is_active"]').val();
            },
            dataSrc: function(json) {
                $('#usersCount').text(json.recordsFiltered || 0);
                return json.data;
            },
            error: function(xhr) {
                console.error('DataTable error:', xhr.responseText);
            }
        },
        columns: [
            // Row number
            { 
                data: null, 
                orderable: false, 
                searchable: false,
                render: function(d, t, r, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            // Photo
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
            // Name
            { 
                data: 'full_name', 
                render: function(d) {
                    return `<strong>${escapeHtml(d) || 'Unknown'}</strong>`;
                }
            },
            // Username
            { 
                data: 'username', 
                render: function(d) {
                    return `<code>${escapeHtml(d) || ''}</code>`;
                }
            },
            // Email
            { 
                data: 'email', 
                render: function(d) {
                    return escapeHtml(d) || '-';
                }
            },
            // Role
            { 
                data: 'role', 
                render: function(d) {
                    const roleColors = {
                        'super_admin': 'danger',
                        'admin': 'primary',
                        'librarian': 'info',
                        'teacher': 'success',
                        'student': 'warning',
                        'guest': 'secondary'
                    };
                    const color = roleColors[d] || 'secondary';
                    const label = (d || '').replace('_', ' ');
                    return `<span class="badge bg-${color}">${label.charAt(0).toUpperCase() + label.slice(1)}</span>`;
                }
            },
            // Department
            { 
                data: 'department', 
                defaultContent: 'N/A'
            },
            // Status
            { 
                data: 'is_active', 
                render: function(d) {
                    return d == 1 
                        ? '<span class="badge bg-success">Active</span>' 
                        : '<span class="badge bg-danger">Inactive</span>';
                }
            },
            // Last Login
            { 
                data: 'last_login', 
                render: function(d) {
                    if (!d) return '<span class="text-muted">Never</span>';
                    const date = new Date(d);
                    if (isNaN(date.getTime())) return d;
                    return date.toLocaleDateString('en-US', { 
                        month: 'short', day: 'numeric', year: 'numeric',
                        hour: '2-digit', minute: '2-digit'
                    });
                }
            },
            // Actions
            { 
                data: null, 
                orderable: false, 
                searchable: false,
                render: function(d, t, r) {
                    const isSelf = r.id == <?php echo get_user_id(); ?>;
                    const isSuperAdmin = r.role === 'super_admin';
                    const canDelete = !isSelf && !isSuperAdmin;
                    
                    let html = '<div class="btn-group btn-group-sm">';
                    
                    // Edit
                    html += `<button class="btn btn-outline-primary edit-user" 
                                     data-id="${r.id}" 
                                     title="Edit"><i class="fas fa-edit"></i></button>`;
                    
                    // Reset Password
                    html += `<button class="btn btn-outline-warning reset-password-btn" 
                                     data-id="${r.id}" 
                                     data-name="${escapeHtml(r.full_name)}"
                                     title="Reset Password"><i class="fas fa-key"></i></button>`;
                    
                    // Toggle Active
                    if (!isSelf) {
                        const toggleIcon = r.is_active == 1 ? 'toggle-on' : 'toggle-off';
                        const toggleClass = r.is_active == 1 ? 'outline-secondary' : 'outline-success';
                        const toggleTitle = r.is_active == 1 ? 'Deactivate' : 'Activate';
                        html += `<button class="btn btn-${toggleClass} toggle-active" 
                                         data-id="${r.id}" 
                                         data-active="${r.is_active}"
                                         data-name="${escapeHtml(r.full_name)}"
                                         title="${toggleTitle}"><i class="fas fa-${toggleIcon}"></i></button>`;
                    }
                    
                    // Delete
                    if (canDelete) {
                        html += `<button class="btn btn-outline-danger delete-user" 
                                         data-id="${r.id}" 
                                         data-name="${escapeHtml(r.full_name)}"
                                         title="Delete"><i class="fas fa-trash"></i></button>`;
                    }
                    
                    html += '</div>';
                    return html;
                }
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[0, 'asc']],
        language: {
            search: "Search:",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>',
            zeroRecords: "No users found",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries",
            infoFiltered: "(filtered from _MAX_ total entries)",
            lengthMenu: "Show _MENU_ entries"
        }
    });
    
    // ✅ Filter form
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
    
    // ✅ Reset filter
    $('#resetFilter').on('click', function() {
        $('#filterForm')[0].reset();
        table.search('').draw();
        table.ajax.reload();
    });
    
    // ✅ Role change — show/hide fields
    $('#userRole').on('change', function() {
        const role = $(this).val();
        $('#studentFields').hide();
        $('#staffFields').hide();
        
        if (role === 'student') {
            $('#studentFields').slideDown();
        } else if (['teacher', 'librarian', 'admin', 'super_admin'].includes(role)) {
            $('#staffFields').slideDown();
        }
    });
    
    // ✅ Form submit
    $('#userForm').on('submit', function(e) {
        e.preventDefault();
        
        const id = $('#userId').val();
        const isEdit = id !== '';
        
        const formData = {
            username: $('#userUsername').val().trim(),
            email: $('#userEmail').val().trim(),
            password: $('#userPassword').val(),
            full_name: $('#userFullName').val().trim(),
            role: $('#userRole').val(),
            phone: $('#userPhone').val().trim(),
            department: $('#userDepartment').val().trim(),
            gender: $('#userGender').val(),
            dob: $('#userDob').val(),
            address: $('#userAddress').val().trim(),
            student_id: $('#userStudentId').val().trim(),
            academic_year: $('#userAcademicYear').val().trim(),
            class_year: $('#userClassYear').val().trim(),
            roll_number: $('#userRollNumber').val().trim(),
            position: $('#userPosition').val().trim(),
            staff_id: $('#userStaffId').val().trim(),
            started_date: $('#userStartedDate').val(),
            is_active: $('#userIsActive').is(':checked') ? 1 : 0,
            csrf_token: CSRF_TOKEN
        };
        
        if (isEdit) {
            formData._method = 'PUT';
        }
        
        if (!formData.username || !formData.email || !formData.full_name) {
            Swal.fire('Error', 'Please fill required fields', 'error');
            return;
        }
        if (!isEdit && !formData.password) {
            Swal.fire('Error', 'Password is required', 'error');
            return;
        }
        if (!formData.role) {
            Swal.fire('Error', 'Please select a role', 'error');
            return;
        }
        
        Swal.fire({
            title: isEdit ? 'Updating...' : 'Creating...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        
        const url = isEdit 
            ? APP_URL + '/api/users/index.php?id=' + id 
            : APP_URL + '/api/users/index.php';
        
        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: isEdit ? 'Updated!' : 'Created!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        $('#userModal').modal('hide');
                        table.ajax.reload();
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.close();
                let message = 'Failed to save user';
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) message = response.message;
                } catch (e) {}
                Swal.fire('Error (' + xhr.status + ')', message, 'error');
            }
        });
    });
    
    // ✅ Reset password form
    $('#resetPasswordForm').on('submit', function(e) {
        e.preventDefault();
        
        const userId = $('#resetUserId').val();
        const newPassword = $('#resetNewPassword').val();
        
        if (!newPassword || newPassword.length < 5) {
            Swal.fire('Error', 'Password must be at least 5 characters', 'error');
            return;
        }
        
        Swal.fire({
            title: 'Resetting...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        
        $.ajax({
            url: APP_URL + '/api/users/reset-password.php',
            method: 'POST',
            data: {
                user_id: userId,
                new_password: newPassword,
                csrf_token: CSRF_TOKEN
            },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Reset!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        $('#resetPasswordModal').modal('hide');
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.close();
                let message = 'Failed to reset password';
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) message = response.message;
                } catch (e) {}
                Swal.fire('Error', message, 'error');
            }
        });
    });
    
    // ✅ Edit user
    $(document).on('click', '.edit-user', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Loading...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        
        $.ajax({
            url: APP_URL + '/api/users/index.php?id=' + id,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.success && response.data) {
                    const u = response.data;
                    
                    $('#userId').val(u.id);
                    $('#userUsername').val(u.username).prop('readonly', true);
                    $('#usernameHint').text('Username cannot be changed');
                    $('#userEmail').val(u.email);
                    $('#userPassword').val('').prop('required', false);
                    $('#passwordRow').find('label').html('Password <small class="text-muted">(leave blank to keep)</small>');
                    $('#userRole').val(u.role).trigger('change');
                    $('#userFullName').val(u.full_name);
                    $('#userPhone').val(u.phone || '');
                    $('#userDepartment').val(u.department || '');
                    $('#userGender').val(u.gender || '');
                    $('#userDob').val(u.dob || '');
                    $('#userAddress').val(u.address || '');
                    $('#userIsActive').prop('checked', u.is_active == 1);
                    
                    // Role-specific
                    $('#userStudentId').val(u.student_id || '');
                    $('#userAcademicYear').val(u.academic_year || '');
                    $('#userClassYear').val(u.class_year || '');
                    $('#userRollNumber').val(u.roll_number || '');
                    $('#userPosition').val(u.position || '');
                    $('#userStaffId').val(u.staff_id || '');
                    $('#userStartedDate').val(u.started_date || '');
                    
                    $('#userModalTitle').html('<i class="fas fa-edit me-2"></i>Edit User');
                    $('#userModal').modal('show');
                } else {
                    Swal.fire('Error', 'Failed to load user', 'error');
                }
            },
            error: function() {
                Swal.close();
                Swal.fire('Error', 'Failed to load user', 'error');
            }
        });
    });
    
    // ✅ Reset password button
    $(document).on('click', '.reset-password-btn', function() {
        $('#resetUserId').val($(this).data('id'));
        $('#resetUserName').text($(this).data('name'));
        $('#resetNewPassword').val('12345');
        $('#resetPasswordModal').modal('show');
    });
    
    // ✅ Toggle active
    $(document).on('click', '.toggle-active', function() {
        const id = $(this).data('id');
        const isActive = $(this).data('active');
        const name = $(this).data('name');
        const action = isActive == 1 ? 'deactivate' : 'activate';
        
        Swal.fire({
            title: `${action.charAt(0).toUpperCase() + action.slice(1)} User?`,
            html: `Are you sure you want to <strong>${action}</strong> "${name}"?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: `Yes, ${action}!`,
            confirmButtonColor: isActive == 1 ? '#d33' : '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: APP_URL + '/api/users/index.php?id=' + id,
                    method: 'POST',
                    data: {
                        _method: 'PUT',
                        full_name: name,
                        is_active: isActive == 1 ? 0 : 1,
                        csrf_token: CSRF_TOKEN
                    },
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => table.ajax.reload());
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        let message = 'Failed to update';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) message = response.message;
                        } catch (e) {}
                        Swal.fire('Error', message, 'error');
                    }
                });
            }
        });
    });
    
    // ✅ Delete user
    $(document).on('click', '.delete-user', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        Swal.fire({
            title: 'Delete User?',
            html: `Delete "<strong>${name}</strong>"?<br><br><span class="text-danger">This action cannot be undone!</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                
                $.ajax({
                    url: APP_URL + '/api/users/index.php?id=' + id,
                    method: 'POST',
                    data: {
                        _method: 'DELETE',
                        csrf_token: CSRF_TOKEN
                    },
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    dataType: 'json',
                    success: function(response) {
                        Swal.close();
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => table.ajax.reload());
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        let message = 'Failed to delete user';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) message = response.message;
                        } catch (e) {}
                        Swal.fire('Error', message, 'error');
                    }
                });
            }
        });
    });
    
    // ✅ Helper functions
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});

// ✅ Show Add User
function showAddUser() {
    $('#userId').val('');
    $('#userUsername').val('').prop('readonly', false);
    $('#usernameHint').text('Min 3 characters');
    $('#userEmail').val('');
    $('#userPassword').val('12345').prop('required', true);
    $('#passwordRow').find('label').html('Password <span class="text-danger">*</span>');
    $('#userRole').val('');
    $('#userFullName').val('');
    $('#userPhone').val('');
    $('#userDepartment').val('');
    $('#userGender').val('');
    $('#userDob').val('');
    $('#userAddress').val('');
    $('#userIsActive').prop('checked', true);
    
    // Role-specific
    $('#userStudentId').val('');
    $('#userAcademicYear').val('');
    $('#userClassYear').val('');
    $('#userRollNumber').val('');
    $('#userPosition').val('');
    $('#userStaffId').val('');
    $('#userStartedDate').val('');
    
    $('#studentFields').hide();
    $('#staffFields').hide();
    
    $('#userModalTitle').html('<i class="fas fa-user-plus me-2"></i>Add User');
    $('#userModal').modal('show');
}

// ✅ Generate random password
function generatePassword() {
    const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    let password = '';
    for (let i = 0; i < 8; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    $('#resetNewPassword').val(password);
    Swal.fire({
        icon: 'success',
        title: 'Generated!',
        text: 'Password: ' + password,
        timer: 2000,
        showConfirmButton: false
    });
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>