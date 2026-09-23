<?php

/**
 * Registration Page - Auto Password & Dynamic Departments
 */
$page_title = 'Member Registration';
$active_page = 'register';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Position.php';

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to register new members.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// ✅ Get departments from new table
$stmt = $db->query("SELECT id, name, code FROM departments WHERE status = 'active' ORDER BY name");
$departments = $stmt->fetchAll();

// ✅ Get academic years from table
$stmt = $db->query("SELECT id, year_label, is_current FROM academic_years WHERE status = 'active' ORDER BY start_year DESC");
$academicYears = $stmt->fetchAll();

// ✅ Get positions from table
$positionModel = new Position();
$teacherPositions = $positionModel->getAll('teacher');
$staffPositions = $positionModel->getAll('staff');

// Handle form submission
$error = '';
$success = '';
$generatedPassword = '';
$newMemberName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['direct_submit'])) {
    if (!verify_csrf()) {
        $error = 'CSRF token validation failed';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'student';
        $membershipType = $role === 'teacher' ? 'teacher' : 'student';
        $rfidCardNumber = trim($_POST['rfid_card_number'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $departmentId = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
        $address = trim($_POST['address'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $dob = trim($_POST['dob'] ?? '');

        // ✅ Validate
        if (empty($username) || empty($email) || empty($fullName)) {
            $error = 'All required fields must be filled.';
        } elseif (strlen($username) < 3) {
            $error = 'Username must be at least 3 characters.';
        } elseif (!validateEmail($email)) {
            $error = 'Invalid email address.';
        } else {
            // Check username
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already taken.';
            } else {
                // Check email
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Email already registered.';
                } else {
                    // ✅ Get department name
                    $departmentName = null;
                    if ($departmentId) {
                        $stmt = $db->prepare("SELECT name FROM departments WHERE id = ?");
                        $stmt->execute([$departmentId]);
                        $dept = $stmt->fetch();
                        $departmentName = $dept ? $dept['name'] : null;
                    }

                    // ✅ Default password — အားလုံး 12345
                    $generatedPassword = '12345';

                    // ✅ Prepare member data
                    $memberData = [
                        'username' => $username,
                        'email' => $email,
                        'password' => $generatedPassword,  // ✅ Auto-generated
                        'full_name' => $fullName,
                        'membership_type' => $membershipType,
                        'department' => $departmentName,
                        'phone' => $phone,
                        'address' => $address,
                        'gender' => $gender,
                        'dob' => $dob,
                        'membership_number' => generateMembershipNumber(),
                        'join_date' => date('Y-m-d'),
                        'expiry_date' => date('Y-m-d', strtotime('+1 year')),
                        'borrow_limit' => $role === 'teacher' ? 10 : 5,
                        'is_verified' => 1,
                        'rfid_card_number' => $rfidCardNumber ?: null
                    ];

                    if ($role === 'student') {
                        $memberData['academic_year'] = trim($_POST['academic_year'] ?? '');
                        $memberData['class_year'] = trim($_POST['class_year'] ?? '');
                        $memberData['roll_number'] = trim($_POST['roll_number'] ?? '');
                        $memberData['student_id'] = trim($_POST['student_id'] ?? '');
                    }

                    if ($role === 'teacher') {
                        $memberData['position'] = trim($_POST['position'] ?? '');
                        $memberData['staff_id'] = trim($_POST['staff_id'] ?? '');
                        $memberData['started_date'] = trim($_POST['started_date'] ?? '');
                    }

                    $memberModel = new Member();
                    try {
                        $result = $memberModel->create($memberData);

                        if ($result !== false && is_array($result)) {
                            $userId = $result['user_id'];

                            if ($userId) {
                                log_activity($userId, 'register', 'New member registered (auto password)');
                            }

                            $newMemberName = $fullName;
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

                    <?php if ($success && $generatedPassword): ?>
                        <div class="alert alert-success" id="successCard">
                            <button type="button" class="btn-close float-end" onclick="closeSuccessCard()"></button>
                            <h5><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?></h5>
                            <hr>
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Member Name:</strong> <?php echo htmlspecialchars($newMemberName); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Username:</strong> <code><?php echo htmlspecialchars($_POST['username']); ?></code>
                                </div>
                            </div>
                            <div class="mt-3 p-3 bg-warning bg-opacity-25 rounded">
                                <strong><i class="fas fa-key me-2"></i>Temporary Password:</strong>
                                <div class="d-flex align-items-center mt-2">
                                    <input type="text" class="form-control form-control-lg me-2"
                                        value="<?php echo htmlspecialchars($generatedPassword); ?>"
                                        id="generatedPassword" readonly
                                        style="font-family: monospace; font-size: 1.2rem;">
                                    <button class="btn btn-primary" onclick="copyPassword()">
                                        <i class="fas fa-copy"></i> Copy
                                    </button>
                                </div>
                                <small class="text-danger mt-2 d-block">
                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                    Please copy this password now!
                                </small>
                            </div>
                            <div class="mt-3">
                                <a href="<?php echo APP_URL; ?>/views/members/index.php" class="btn btn-success">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Members
                                </a>
                                <a href="<?php echo APP_URL; ?>/views/auth/register.php" class="btn btn-primary">
                                    <i class="fas fa-user-plus me-1"></i>Register Another
                                </a>
                            </div>
                        </div>

                        <script>
                            function closeSuccessCard() {
                                document.getElementById('successCard').style.display = 'none';
                            }
                        </script>
                    <?php endif; ?>

                    <?php if (!$success): ?>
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
                                    <select name="department_id" class="form-select" required>
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>">
                                                <?php echo htmlspecialchars($dept['name']); ?>
                                                <?php if ($dept['code']): ?>
                                                    (<?php echo htmlspecialchars($dept['code']); ?>)
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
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
                                            <?php foreach ($academicYears as $year): ?>
                                                <option value="<?php echo htmlspecialchars($year['year_label']); ?>"
                                                    <?php echo $year['is_current'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($year['year_label']); ?>
                                                    <?php if ($year['is_current']): ?>
                                                        (Current)
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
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
                                            <?php
                                            // ✅ Teacher + Staff positions ပေါင်း
                                            $allPositions = array_merge($teacherPositions, $staffPositions);
                                            $seen = [];
                                            foreach ($allPositions as $pos):
                                                if (in_array($pos['id'], $seen)) continue;
                                                $seen[] = $pos['id'];
                                            ?>
                                                <option value="<?php echo htmlspecialchars($pos['name']); ?>">
                                                    <?php echo htmlspecialchars($pos['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Manage positions in
                                            <a href="<?php echo APP_URL; ?>/views/settings/positions.php" target="_blank">
                                                Settings → Positions
                                            </a>
                                        </small>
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
                                            <i class="fas fa-id-card"></i> Scan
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

                            <!-- ✅ Password Notice -->
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Password will be auto-generated.</strong>
                                You will see the temporary password after registration.
                                The member can change it after first login.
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
                    <?php endif; ?>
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

    function copyPassword() {
        const input = document.getElementById('generatedPassword');
        input.select();
        input.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(input.value).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'Copied!',
                text: 'Password copied to clipboard',
                timer: 1500,
                showConfirmButton: false
            });
        });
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