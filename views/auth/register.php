<?php
/**
 * Registration Page - Complete with Student and Teacher/Staff Fields
 */
$page_title = 'Member Registration';
$active_page = 'register';

// Include required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// Only librarians and admins can register new members
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to register new members.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

// Get departments for dropdown
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $stmt->fetchAll();

// Start output buffering
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-user-plus me-2"></i>Member Registration</h4>
                    <small>Register new student or teacher/staff member</small>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['flash_error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?php echo APP_URL; ?>/api/auth/register" id="registerForm">
                        <?php echo csrf_field(); ?>
                        
                        <!-- Role Selection -->
                        <div class="mb-3">
                            <label class="form-label required fw-bold">Member Type <span class="text-danger">*</span></label>
                            <select name="role" id="roleSelect" class="form-select" required>
                                <option value="">-- Select Member Type --</option>
                                <option value="student">Student</option>
                                <option value="teacher">Teacher / Staff</option>
                            </select>
                        </div>

                        <hr>

                        <!-- Personal Information -->
                        <h5 class="text-primary mb-3"><i class="fas fa-user me-2"></i>Personal Information</h5>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" placeholder="Enter full name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" placeholder="Enter email address" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Phone <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control" placeholder="Enter phone number" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" name="dob" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Department <span class="text-danger">*</span></label>
                                <select name="department" class="form-select" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept['department']); ?>">
                                            <?php echo htmlspecialchars($dept['department']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="Other">Other (Please specify)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Enter address"></textarea>
                        </div>

                        <!-- Student Specific Fields -->
                        <div id="studentFields" style="display:none;">
                            <hr>
                            <h5 class="text-success mb-3"><i class="fas fa-graduation-cap me-2"></i>Student Information</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">Academic Year <span class="text-danger">*</span></label>
                                    <select name="academic_year" class="form-select">
                                        <option value="">Select Academic Year</option>
                                        <option value="2024-2025">2024-2025</option>
                                        <option value="2025-2026">2025-2026</option>
                                        <option value="2026-2027">2026-2027</option>
                                        <option value="2027-2028">2027-2028</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">Class Year <span class="text-danger">*</span></label>
                                    <input type="text" name="class_year" class="form-control" placeholder="e.g., V-CEIT">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Roll Number <span class="text-danger">*</span></label>
                                <input type="text" name="roll_number" class="form-control" placeholder="e.g., V-CEIT-1">
                            </div>
                        </div>

                        <!-- Staff/Teacher Specific Fields -->
                        <div id="staffFields" style="display:none;">
                            <hr>
                            <h5 class="text-info mb-3"><i class="fas fa-chalkboard-teacher me-2"></i>Teacher/Staff Information</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">Position/Rank <span class="text-danger">*</span></label>
                                    <select name="position" class="form-select">
                                        <option value="">Select Position</option>
                                        <option value="Lecturer">Lecturer</option>
                                        <option value="Assistant Professor">Assistant Professor</option>
                                        <option value="Associate Professor">Associate Professor</option>
                                        <option value="Professor">Professor</option>
                                        <option value="Instructor">Instructor</option>
                                        <option value="Senior Staff">Senior Staff</option>
                                        <option value="Staff">Staff</option>
                                        <option value="Administrator">Administrator</option>
                                        <option value="Manager">Manager</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">Staff ID <span class="text-danger">*</span></label>
                                    <input type="text" name="staff_id" class="form-control" placeholder="Enter staff ID">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Started Date <span class="text-danger">*</span></label>
                                <input type="date" name="started_date" class="form-control">
                            </div>
                        </div>

                        <!-- Library Card Information -->
                        <hr>
                        <h5 class="text-warning mb-3"><i class="fas fa-id-card me-2"></i>Library Card Information</h5>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">RFID Card Number</label>
                                <div class="input-group">
                                    <input type="text" name="rfid_card_number" id="rfidInput" class="form-control" 
                                           placeholder="Scan RFID card or enter manually">
                                    <button class="btn btn-outline-primary" type="button" id="scanRfidBtn">
                                        <i class="fas fa-rfid"></i> Scan
                                    </button>
                                </div>
                                <small class="text-muted">Scan the RFID card using the USB reader</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control" placeholder="Choose a username" required>
                                <small class="text-muted">Used for login (min 3 characters)</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="password" id="password" class="form-control" 
                                           placeholder="Min 8 characters" required minlength="8">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="toggleIcon"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Minimum 8 characters with letters and numbers</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                            </div>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus me-2"></i>Register Member
                            </button>
                            <div class="text-center">
                                <a href="<?php echo APP_URL; ?>/views/members/index.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Members List
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const password = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (password.type === 'password') {
        password.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        password.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

$(document).ready(function() {
    // Show/hide fields based on role
    const roleSelect = $('#roleSelect');
    const studentFields = $('#studentFields');
    const staffFields = $('#staffFields');

    roleSelect.on('change', function() {
        const role = $(this).val();
        studentFields.hide();
        staffFields.hide();
        
        // Remove required attributes
        studentFields.find('input, select').prop('required', false);
        staffFields.find('input, select').prop('required', false);

        if (role === 'student') {
            studentFields.slideDown();
            studentFields.find('input, select').prop('required', true);
        } else if (role === 'teacher') {
            staffFields.slideDown();
            staffFields.find('input, select').prop('required', true);
        }
    });

    // RFID Scan simulation
    $('#scanRfidBtn').on('click', function() {
        const rfid = 'RFID' + String(Math.floor(Math.random() * 9999999999)).padStart(10, '0');
        $('#rfidInput').val(rfid);
        Swal.fire({
            icon: 'info',
            title: 'RFID Scanned',
            text: 'RFID Card: ' + rfid,
            timer: 2000,
            showConfirmButton: false
        });
    });

    // Form submission
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = {};
        formData.forEach((value, key) => data[key] = value);
        
        // Validation
        if (data.password !== data.confirm_password) {
            Swal.fire('Error', 'Passwords do not match!', 'error');
            return;
        }

        if (data.password.length < 8) {
            Swal.fire('Error', 'Password must be at least 8 characters!', 'error');
            return;
        }

        Swal.fire({
            title: 'Registering...',
            text: 'Please wait while we create the account.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Registration Successful!',
                        text: response.message || 'Member registered successfully.',
                        timer: 3000,
                        showConfirmButton: true
                    }).then(() => {
                        window.location.href = APP_URL + '/views/members/index.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Registration Failed',
                        text: response.message || 'An error occurred'
                    });
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                let message = 'An error occurred. Please try again.';
                if (response && response.message) {
                    message = response.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            }
        });
    });
});
</script>

<style>
.required::after {
    content: '';
}
.text-danger {
    color: #dc3545 !important;
}
</style>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>