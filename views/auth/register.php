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
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Member.php';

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

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['direct_submit'])) {
    // Verify CSRF
    if (!verify_csrf()) {
        $error = 'CSRF token validation failed';
    } else {
        // Get form data
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'student';
        $membershipType = $role === 'teacher' ? 'teacher' : 'student';
        $rfidCardNumber = trim($_POST['rfid_card_number'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $dob = trim($_POST['dob'] ?? '');

        // Validation
        if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
            $error = 'All required fields must be filled.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (!validateEmail($email)) {
            $error = 'Invalid email address.';
        } else {
            // Check if username exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already taken.';
            } else {
                // Check if email exists
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Email already registered.';
                } else {
                    // ✅ Prepare ALL data for Member::create()
                    $memberData = [
                        // User data (required for user creation)
                        'username' => $username,
                        'email' => $email,
                        'password' => $password,
                        'full_name' => $fullName,
                        'membership_type' => $membershipType,
                        'department' => $department,
                        'phone' => $phone,
                        'address' => $address,
                        'gender' => $gender,
                        'dob' => $dob,
                        
                        // Member data
                        'membership_number' => generateMembershipNumber(),
                        'join_date' => date('Y-m-d'),
                        'expiry_date' => date('Y-m-d', strtotime('+1 year')),
                        'borrow_limit' => $role === 'teacher' ? 10 : 5,
                        'is_verified' => 1,
                        'rfid_card_number' => $rfidCardNumber
                    ];

                    // ✅ Student specific fields
                    if ($role === 'student') {
                        $memberData['academic_year'] = trim($_POST['academic_year'] ?? '');
                        $memberData['class_year'] = trim($_POST['class_year'] ?? '');
                        $memberData['roll_number'] = trim($_POST['roll_number'] ?? '');
                        $memberData['student_id'] = trim($_POST['student_id'] ?? '');
                        $memberData['major'] = trim($_POST['major'] ?? '');
                        $memberData['course'] = trim($_POST['course'] ?? '');
                        $memberData['year_level'] = trim($_POST['year_level'] ?? '');
                    }

                    // ✅ Teacher specific fields
                    if ($role === 'teacher') {
                        $memberData['position'] = trim($_POST['position'] ?? '');
                        $memberData['staff_id'] = trim($_POST['staff_id'] ?? '');
                        $memberData['started_date'] = trim($_POST['started_date'] ?? '');
                    }

                    // ✅ Create member using Member model
                    $memberModel = new Member();
                    try {
                        $result = $memberModel->create($memberData);
                        
                        // ✅ Check if creation was successful (returns array or false)
                        if ($result !== false && is_array($result)) {
                            $memberId = $result['member_id'];
                            $userId = $result['user_id'];
                            
                            // ✅ Log activity with valid user_id
                            if ($userId) {
                                log_activity($userId, 'register', 'New member registered');
                            }
                            
                            $success = 'Member registered successfully!';
                        } else {
                            $error = 'Failed to create member record. Please check logs.';
                        }
                    } catch (Exception $e) {
                        $error = 'Error: ' . $e->getMessage();
                        error_log("Member registration error: " . $e->getMessage());
                    }
                }
            }
        }
    }
}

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
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            <div class="mt-2">
                                <a href="<?php echo APP_URL; ?>/views/members/index.php" class="btn btn-sm btn-success">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Members
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="registerForm">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="direct_submit" value="1">
                        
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
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">Roll Number <span class="text-danger">*</span></label>
                                    <input type="text" name="roll_number" class="form-control" placeholder="e.g., V-CEIT-1">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Student ID</label>
                                    <input type="text" name="student_id" class="form-control" placeholder="Enter student ID">
                                </div>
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
    const roleSelect = $('#roleSelect');
    const studentFields = $('#studentFields');
    const staffFields = $('#staffFields');

    roleSelect.on('change', function() {
        const role = $(this).val();
        studentFields.hide();
        staffFields.hide();
        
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

    $('#registerForm').on('submit', function(e) {
        const password = $('#password').val();
        const confirm = $('input[name="confirm_password"]').val();
        
        if (password !== confirm) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Passwords do not match!'
            });
            return false;
        }
        
        if (password.length < 8) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Password must be at least 8 characters!'
            });
            return false;
        }
        
        return true;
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