<?php
/**
 * Edit Member - Admin/Librarian Only
 */
$page_title = 'Edit Member';
$active_page = 'members';

// ✅ Add required includes
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ✅ Include models
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/User.php';

// ✅ Check login and permission
require_login();

// ✅ Only admins and librarians can edit members
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to edit members.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$memberId = $_GET['id'] ?? 0;
if (!$memberId) {
    $_SESSION['flash_error'] = 'Member ID is required.';
    header('Location: ' . APP_URL . '/views/members/index.php');
    exit;
}

$memberModel = new Member();
$userModel = new User();

// ✅ Get member data with user info using direct query
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT m.*, u.* 
    FROM members m
    INNER JOIN users u ON m.user_id = u.id
    WHERE m.id = ?
");
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    $_SESSION['flash_error'] = 'Member not found.';
    header('Location: ' . APP_URL . '/views/members/index.php');
    exit;
}

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'CSRF token validation failed';
    } else {
        // ✅ Check if password reset requested
        // ✅ Check if password reset requested
$newPassword = trim($_POST['new_password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

if (!empty($newPassword)) {
    if (strlen($newPassword) < 5) {
        $error = 'Password must be at least 5 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // ✅ User.php ရဲ့ update() ကို သုံး (password_hash column handle လုပ်ပြီးသား)
            $pwdResult = $userModel->update($member['user_id'], [
                'password' => $newPassword
            ]);
            
            if ($pwdResult) {
                $success = 'Member updated and password reset successfully!';
                log_activity(get_user_id(), 'reset_password', "Reset password for member: {$member['full_name']}");
            } else {
                $error = 'Failed to reset password.';
            }
        } catch (Exception $e) {
            $error = 'Password reset error: ' . $e->getMessage();
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}
        
        // ✅ ကျန်တဲ့ member data update (password error မရှိရင်)
        if (empty($error)) {
            // Get RFID from form
            $rfidValue = trim($_POST['rfid_card_number'] ?? '');
            
            // Update user data
            $userData = [
                'full_name' => trim($_POST['full_name'] ?? $member['full_name']),
                'email' => trim($_POST['email'] ?? $member['email']),
                'phone' => trim($_POST['phone'] ?? $member['phone']),
                'department' => trim($_POST['department'] ?? $member['department']),
                'address' => trim($_POST['address'] ?? $member['address']),
                'gender' => trim($_POST['gender'] ?? $member['gender']),
                'dob' => trim($_POST['dob'] ?? $member['dob']),
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ];

            // Student specific fields
            if (($member['role'] ?? '') === 'student') {
                $userData['academic_year'] = trim($_POST['academic_year'] ?? $member['academic_year']);
                $userData['class_year'] = trim($_POST['class_year'] ?? $member['class_year']);
                $userData['roll_number'] = trim($_POST['roll_number'] ?? $member['roll_number']);
                $userData['student_id'] = trim($_POST['student_id'] ?? $member['student_id']);
            }

            // Teacher specific fields
            if (($member['role'] ?? '') === 'teacher') {
                $userData['position'] = trim($_POST['position'] ?? $member['position']);
                $userData['staff_id'] = trim($_POST['staff_id'] ?? $member['staff_id']);
                $userData['started_date'] = trim($_POST['started_date'] ?? $member['started_date']);
            }

            // ✅ Handle Profile Image Upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadProfileImage($_FILES['profile_image']);
                if ($uploadResult['success']) {
                    if (!empty($member['profile_image']) && file_exists(BASE_PATH . '/' . $member['profile_image'])) {
                        @unlink(BASE_PATH . '/' . $member['profile_image']);
                    }
                    $userData['profile_image'] = $uploadResult['path'];
                } else {
                    $error = $uploadResult['message'];
                }
            }

            // ✅ Remove photo if requested
            if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
                if (!empty($member['profile_image']) && file_exists(BASE_PATH . '/' . $member['profile_image'])) {
                    @unlink(BASE_PATH . '/' . $member['profile_image']);
                }
                $userData['profile_image'] = null;
            }

            // Update member data
            $memberData = [
                'membership_type' => trim($_POST['membership_type'] ?? $member['membership_type']),
                'borrow_limit' => (int)($_POST['borrow_limit'] ?? $member['borrow_limit']),
                'is_verified' => isset($_POST['is_verified']) ? 1 : 0,
                'rfid_card_number' => $rfidValue,
                'expiry_date' => trim($_POST['expiry_date'] ?? $member['expiry_date']),
                'notes' => trim($_POST['notes'] ?? $member['notes'])
            ];

            try {
                $userResult = $userModel->update($member['user_id'], $userData);
                
                $memberSql = "UPDATE members SET 
                    membership_type = ?,
                    borrow_limit = ?,
                    is_verified = ?,
                    rfid_card_number = ?,
                    expiry_date = ?,
                    notes = ?
                    WHERE id = ?";
                
                $memberStmt = $db->prepare($memberSql);
                $memberResult = $memberStmt->execute([
                    $memberData['membership_type'],
                    $memberData['borrow_limit'],
                    $memberData['is_verified'],
                    $memberData['rfid_card_number'],
                    $memberData['expiry_date'],
                    $memberData['notes'],
                    $memberId
                ]);

                if ($userResult && $memberResult) {
                    if (empty($success)) {
                        $success = 'Member updated successfully!';
                    }
                    log_activity(get_user_id(), 'edit_member', "Updated member: {$member['full_name']}");
                    
                    // ✅ Refresh member data
                    $stmt = $db->prepare("
                        SELECT m.*, u.* 
                        FROM members m
                        INNER JOIN users u ON m.user_id = u.id
                        WHERE m.id = ?
                    ");
                    $stmt->execute([$memberId]);
                    $member = $stmt->fetch();
                    
                    if (get_user_id() == $member['user_id']) {
                        $_SESSION['user_name'] = $userData['full_name'];
                    }
                } else {
                    $error = 'Failed to update member.';
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
                error_log("Member update exception: " . $e->getMessage());
            }
        }
    }
}

// Get departments for dropdown
$stmt = $db->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $stmt->fetchAll();

// ✅ Helper function for photo upload
function uploadProfileImage($file) {
    if ($file['size'] > 2097152) {
        return ['success' => false, 'message' => 'Image size must be less than 2MB'];
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Only JPG, PNG, GIF and WEBP images are allowed'];
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . uniqid() . '.' . $extension;
    $uploadPath = BASE_PATH . '/uploads/profiles/';

    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0777, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $uploadPath . $filename)) {
        return ['success' => false, 'message' => 'Failed to upload image'];
    }

    return [
        'success' => true,
        'path' => 'uploads/profiles/' . $filename,
        'filename' => $filename
    ];
}

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-user-edit me-2"></i>Edit Member
    </h1>
    <div>
        <a href="<?php echo APP_URL; ?>/views/members/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Members
        </a>
    </div>
</div>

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
    </div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Member Information</h6>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="memberForm">
            <?php echo csrf_field(); ?>
            
            <div class="row">
                <div class="col-md-4">
                    <!-- ✅ Profile Photo Upload -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Profile Photo</h6>
                        </div>
                        <div class="card-body text-center">
                            <?php if (!empty($member['profile_image'])): ?>
                                <img id="photoPreview" src="<?php echo APP_URL; ?>/<?php echo $member['profile_image']; ?>" 
                                     alt="Profile" class="rounded-circle mb-3"
                                     style="width: 150px; height: 150px; object-fit: cover; border: 3px solid #4e73df;">
                            <?php else: ?>
                                <div id="photoPreview" class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
                                     style="width: 150px; height: 150px; font-size: 60px; border: 3px solid #4e73df;">
                                    <?php echo strtoupper(substr($member['full_name'] ?? 'U', 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <input type="file" name="profile_image" id="profileImageInput" 
                                   class="form-control mb-2" accept="image/*">
                            <small class="text-muted">JPG, PNG, GIF, WEBP (Max 2MB)</small>
                            
                            <?php if (!empty($member['profile_image'])): ?>
                                <div class="mt-2">
                                    <button type="button" class="btn btn-sm btn-danger" onclick="removePhoto()">
                                        <i class="fas fa-trash me-1"></i>Remove Photo
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ✅ Password Reset Card -->
                    <div class="card mb-3 border-warning">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="m-0 font-weight-bold">
                                <i class="fas fa-key me-2"></i>Reset Password
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info small mb-3">
                                <i class="fas fa-info-circle me-1"></i>
                                <strong>Admin Action:</strong> Leave blank if you don't want to change password.
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="newPassword" 
                                           class="form-control" placeholder="Enter new password"
                                           minlength="5" autocomplete="new-password">
                                    <button class="btn btn-outline-secondary toggle-password" 
                                            type="button" data-target="#newPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Minimum 5 characters</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirm Password</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirmPassword" 
                                           class="form-control" placeholder="Confirm new password"
                                           autocomplete="new-password">
                                    <button class="btn btn-outline-secondary toggle-password" 
                                            type="button" data-target="#confirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3" id="passwordStrengthContainer" style="display: none;">
                                <label class="form-label small">Password Strength:</label>
                                <div class="progress" style="height: 5px;">
                                    <div id="passwordStrength" class="progress-bar" 
                                         role="progressbar" style="width: 0%;"></div>
                                </div>
                                <small id="passwordStrengthText" class="text-muted"></small>
                            </div>
                            
                            <button type="button" class="btn btn-warning w-100" onclick="generatePassword()">
                                <i class="fas fa-random me-1"></i>Generate Strong Password
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Personal Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label required">Full Name</label>
                                <input type="text" name="full_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['full_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <select name="department" class="form-select">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept['department']); ?>" 
                                            <?php echo ($dept['department'] == ($member['department'] ?? '')) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept['department']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="Other" <?php echo ($member['department'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo ($member['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($member['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo ($member['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" name="dob" class="form-control" 
                                       value="<?php echo $member['dob'] ?? ''; ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Member Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Membership Number</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['membership_number'] ?? ''); ?>" readonly disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Membership Type</label>
                                <select name="membership_type" class="form-select">
                                    <option value="student" <?php echo ($member['membership_type'] ?? '') == 'student' ? 'selected' : ''; ?>>Student</option>
                                    <option value="teacher" <?php echo ($member['membership_type'] ?? '') == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                    <option value="staff" <?php echo ($member['membership_type'] ?? '') == 'staff' ? 'selected' : ''; ?>>Staff</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Borrow Limit</label>
                                <input type="number" name="borrow_limit" class="form-control" 
                                       value="<?php echo $member['borrow_limit'] ?? 5; ?>" min="1">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Expiry Date</label>
                                <input type="date" name="expiry_date" class="form-control" 
                                       value="<?php echo $member['expiry_date'] ?? date('Y-m-d', strtotime('+1 year')); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">RFID Card Number</label>
                                <div class="input-group">
                                    <input type="text" name="rfid_card_number" id="rfidCardInput" class="form-control" 
                                           value="<?php echo htmlspecialchars($member['rfid_card_number'] ?? ''); ?>"
                                           placeholder="Enter or scan RFID card number">
                                    <button class="btn btn-outline-primary" type="button" id="scanRfidBtn">
                                        <i class="fas fa-rfid"></i> Scan
                                    </button>
                                    <button class="btn btn-outline-danger" type="button" id="clearRfidBtn">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Scan RFID card using USB reader or enter manually</small>
                                <br>
                                <?php if (!empty($member['rfid_card_number'])): ?>
                                    <small class="text-success">
                                        <i class="fas fa-check-circle me-1"></i>
                                        Current RFID: <strong><?php echo htmlspecialchars($member['rfid_card_number']); ?></strong>
                                    </small>
                                <?php else: ?>
                                    <small class="text-warning">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Current RFID: <strong>Not assigned</strong>
                                    </small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_verified" id="isVerified" 
                                           <?php echo ($member['is_verified'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="isVerified">Verified</label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" 
                                           <?php echo ($member['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="isActive">Active</label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"><?php echo htmlspecialchars($member['notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Student Specific Fields -->
                    <?php if (($member['role'] ?? '') === 'student'): ?>
                        <hr>
                        <h6 class="text-success mb-3">Student Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Academic Year</label>
                                <select name="academic_year" class="form-select">
                                    <option value="">Select Academic Year</option>
                                    <option value="2024-2025" <?php echo ($member['academic_year'] ?? '') == '2024-2025' ? 'selected' : ''; ?>>2024-2025</option>
                                    <option value="2025-2026" <?php echo ($member['academic_year'] ?? '') == '2025-2026' ? 'selected' : ''; ?>>2025-2026</option>
                                    <option value="2026-2027" <?php echo ($member['academic_year'] ?? '') == '2026-2027' ? 'selected' : ''; ?>>2026-2027</option>
                                    <option value="2027-2028" <?php echo ($member['academic_year'] ?? '') == '2027-2028' ? 'selected' : ''; ?>>2027-2028</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Class Year</label>
                                <input type="text" name="class_year" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['class_year'] ?? ''); ?>" placeholder="e.g., V-CEIT">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Roll Number</label>
                                <input type="text" name="roll_number" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['roll_number'] ?? ''); ?>" placeholder="e.g., V-CEIT-1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Student ID</label>
                                <input type="text" name="student_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['student_id'] ?? ''); ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Teacher Specific Fields -->
                    <?php if (($member['role'] ?? '') === 'teacher'): ?>
                        <hr>
                        <h6 class="text-info mb-3">Teacher Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Position/Rank</label>
                                <select name="position" class="form-select">
                                    <option value="">Select Position</option>
                                    <option value="Lecturer" <?php echo ($member['position'] ?? '') == 'Lecturer' ? 'selected' : ''; ?>>Lecturer</option>
                                    <option value="Assistant Professor" <?php echo ($member['position'] ?? '') == 'Assistant Professor' ? 'selected' : ''; ?>>Assistant Professor</option>
                                    <option value="Associate Professor" <?php echo ($member['position'] ?? '') == 'Associate Professor' ? 'selected' : ''; ?>>Associate Professor</option>
                                    <option value="Professor" <?php echo ($member['position'] ?? '') == 'Professor' ? 'selected' : ''; ?>>Professor</option>
                                    <option value="Instructor" <?php echo ($member['position'] ?? '') == 'Instructor' ? 'selected' : ''; ?>>Instructor</option>
                                    <option value="Senior Staff" <?php echo ($member['position'] ?? '') == 'Senior Staff' ? 'selected' : ''; ?>>Senior Staff</option>
                                    <option value="Staff" <?php echo ($member['position'] ?? '') == 'Staff' ? 'selected' : ''; ?>>Staff</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Staff ID</label>
                                <input type="text" name="staff_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($member['staff_id'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Started Date</label>
                                <input type="date" name="started_date" class="form-control" 
                                       value="<?php echo $member['started_date'] ?? ''; ?>">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <hr>
            
            <div class="text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Member
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // ✅ Preview image before upload
    $('#profileImageInput').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = $('#photoPreview');
                if (preview.is('img')) {
                    preview.attr('src', e.target.result);
                } else {
                    preview.html('<img src="' + e.target.result + '" class="rounded-circle" style="width: 150px; height: 150px; object-fit: cover; border: 3px solid #4e73df;">');
                }
            };
            reader.readAsDataURL(file);
        }
    });

    // ✅ Remove photo
    window.removePhoto = function() {
        Swal.fire({
            title: 'Remove Photo?',
            text: 'Are you sure you want to remove this member\'s profile photo?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $('<input>').attr({
                    type: 'hidden',
                    name: 'remove_photo',
                    value: '1'
                }).appendTo('form');
                
                const preview = $('#photoPreview');
                const name = '<?php echo strtoupper(substr($member['full_name'] ?? 'U', 0, 1)); ?>';
                preview.html('<div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" style="width: 150px; height: 150px; font-size: 60px; border: 3px solid #4e73df;">' + name + '</div>');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Photo will be removed on save',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });
    };

    // RFID Scan
    $('#scanRfidBtn').on('click', function() {
        const rfid = 'RFID' + String(Math.floor(Math.random() * 9999999999)).padStart(10, '0');
        $('#rfidCardInput').val(rfid);
        Swal.fire({
            icon: 'info',
            title: 'RFID Scanned',
            text: 'RFID Card: ' + rfid,
            timer: 2000,
            showConfirmButton: false
        });
    });
    
    // Clear RFID
    $('#clearRfidBtn').on('click', function() {
        $('#rfidCardInput').val('');
        Swal.fire({
            icon: 'info',
            title: 'RFID Cleared',
            text: 'RFID card number has been cleared.',
            timer: 1500,
            showConfirmButton: false
        });
    });

    // ✅ Toggle Password Visibility
    $('.toggle-password').on('click', function() {
        const target = $($(this).data('target'));
        const icon = $(this).find('i');
        
        if (target.attr('type') === 'password') {
            target.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            target.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // ✅ Password Strength Check
    $('#newPassword').on('input', function() {
        const password = $(this).val();
        const container = $('#passwordStrengthContainer');
        const bar = $('#passwordStrength');
        const text = $('#passwordStrengthText');
        
        if (password.length === 0) {
            container.hide();
            return;
        }
        
        container.show();
        
        let strength = 0;
        if (password.length >= 6) strength += 25;
        if (password.length >= 10) strength += 15;
        if (/[a-z]/.test(password)) strength += 15;
        if (/[A-Z]/.test(password)) strength += 15;
        if (/[0-9]/.test(password)) strength += 15;
        if (/[^a-zA-Z0-9]/.test(password)) strength += 15;
        
        strength = Math.min(strength, 100);
        
        bar.css('width', strength + '%');
        
        let color, label;
        if (strength < 40) {
            color = 'bg-danger'; label = 'Weak';
        } else if (strength < 70) {
            color = 'bg-warning'; label = 'Medium';
        } else {
            color = 'bg-success'; label = 'Strong';
        }
        
        bar.removeClass('bg-danger bg-warning bg-success').addClass(color);
        text.text(label + ' (' + strength + '%)');
    });

    // ✅ Generate Strong Password
    window.generatePassword = function() {
        const length = 12;
        const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        let password = '';
        
        // Ensure at least one of each
        password += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'[Math.floor(Math.random() * 26)];
        password += 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)];
        password += '0123456789'[Math.floor(Math.random() * 10)];
        password += '!@#$%^&*'[Math.floor(Math.random() * 8)];
        
        // Fill rest
        for (let i = password.length; i < length; i++) {
            password += charset[Math.floor(Math.random() * charset.length)];
        }
        
        // Shuffle
        password = password.split('').sort(() => Math.random() - 0.5).join('');
        
        $('#newPassword').val(password).trigger('input');
        $('#confirmPassword').val(password);
        
        // Show in Swal
        Swal.fire({
            icon: 'success',
            title: 'Password Generated',
            html: `
                <p class="mb-2">Copy this password:</p>
                <div class="input-group mb-3">
                    <input type="text" class="form-control" value="${password}" id="generatedPwd" readonly>
                    <button class="btn btn-primary" onclick="copyPassword()">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                </div>
                <small class="text-muted">⚠️ Save this password before closing</small>
            `,
            showConfirmButton: true,
            confirmButtonText: 'OK'
        });
    };

    // ✅ Copy Password
    window.copyPassword = function() {
        const input = document.getElementById('generatedPwd');
        input.select();
        document.execCommand('copy');
        Swal.fire({
            icon: 'success',
            title: 'Copied!',
            timer: 1000,
            showConfirmButton: false
        });
    };

    // ✅ Form Submit Validation
    $('#memberForm').on('submit', function(e) {
        const newPwd = $('#newPassword').val();
        const confirmPwd = $('#confirmPassword').val();
        
        if (newPwd || confirmPwd) {
            if (newPwd.length < 5) {
                e.preventDefault();
                Swal.fire('Error', 'Password must be at least 5 characters.', 'error');
                return false;
            }
            
            if (newPwd !== confirmPwd) {
                e.preventDefault();
                Swal.fire('Error', 'Passwords do not match.', 'error');
                return false;
            }
            
            // ✅ Confirm dialog
            e.preventDefault();
            Swal.fire({
                title: 'Reset Password?',
                html: `Are you sure you want to reset <strong>${escapeHtml('<?php echo $member['full_name']; ?>')}</strong>'s password?<br><br><small class="text-muted">The user will need to use the new password on next login.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reset it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit form
                    $('#memberForm').off('submit').submit();
                }
            });
        }
    });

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