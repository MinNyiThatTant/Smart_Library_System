<?php
/**
 * My Profile - For Teachers and Students
 */
$page_title = 'My Profile';
$active_page = 'profile';

// ✅ Add required includes
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ✅ Include models
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Borrow.php';

// ✅ Check login
require_login();

// ✅ Only teachers and students can access this page
// if (!is_normal_user()) {
//     $_SESSION['flash_error'] = 'You do not have permission to access this page.';
//     header('Location: ' . APP_URL . '/views/dashboard/index.php');
//     exit;
// }

$userId = get_user_id();
$db = Database::getInstance()->getConnection();

// ✅ Get user info with error handling
try {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    $user = false;
    error_log("Error fetching user: " . $e->getMessage());
}

// ✅ Get member info with error handling
try {
    $stmt = $db->prepare("SELECT * FROM members WHERE user_id = ?");
    $stmt->execute([$userId]);
    $member = $stmt->fetch();
} catch (Exception $e) {
    $member = false;
    error_log("Error fetching member: " . $e->getMessage());
}

// ✅ If user not found, redirect
if (!$user) {
    $_SESSION['flash_error'] = 'User not found. Please contact administrator.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

// ✅ If member not found, create a default one or redirect
// ✅ If member not found
if (!$member) {
    // ✅ Admin/Librarian — Member record မလိုဘူး
    $isStaff = has_role('admin') || has_role('super_admin') || has_role('librarian');
    
    if ($isStaff) {
        // ✅ Empty member data
        $member = [
            'id' => 0,
            'membership_number' => 'N/A',
            'membership_type' => $user['role'],
            'rfid_card_number' => null,
            'join_date' => $user['created_at'] ?? date('Y-m-d'),
            'expiry_date' => null,
            'borrow_limit' => 0,
            'outstanding_fines' => 0,
            'is_verified' => 1
        ];
    } else {
        // ✅ Teacher/Student — Member record ဖန်တီး
        try {
            $memberModel = new Member();
            $memberData = [
                'user_id' => $userId,
                'membership_number' => generateMembershipNumber(),
                'membership_type' => $user['role'] === 'teacher' ? 'teacher' : 'student',
                'join_date' => date('Y-m-d'),
                'expiry_date' => date('Y-m-d', strtotime('+1 year')),
                'borrow_limit' => $user['role'] === 'teacher' ? 10 : 5,
                'is_verified' => 1
            ];
            $memberModel->create($memberData);
            
            // Fetch the newly created member
            $stmt = $db->prepare("SELECT * FROM members WHERE user_id = ?");
            $stmt->execute([$userId]);
            $member = $stmt->fetch();
        } catch (Exception $e) {
            error_log("Error creating member: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Member record not found. Please contact librarian.';
            header('Location: ' . APP_URL . '/views/dashboard/index.php');
            exit;
        }
    }
}

// Get borrow stats
// Get borrow stats
$borrowStats = [
    'total_borrowings' => 0,
    'current_borrowings' => 0,
    'overdue_count' => 0,
    'returned_count' => 0
];

if (!empty($member['id'])) {
    try {
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_borrowings,
                SUM(CASE WHEN status IN ('borrowed', 'overdue') THEN 1 ELSE 0 END) as current_borrowings,
                SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_count
            FROM borrowings 
            WHERE member_id = ?
        ");
        $stmt->execute([$member['id']]);
        $borrowStats = $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error fetching borrow stats: " . $e->getMessage());
    }
}

// Get recent borrowings
try {
    $stmt = $db->prepare("
        SELECT b.*, bk.title as book_title, bk.isbn, bk.barcode,
               bc.copy_number, bc.barcode as copy_barcode,
               DATEDIFF(CURDATE(), b.due_date) as days_overdue,
               CASE 
                   WHEN b.due_date < CURDATE() AND b.status != 'returned' THEN TRUE 
                   ELSE FALSE 
               END as is_overdue
        FROM borrowings b
        INNER JOIN books bk ON b.book_id = bk.id
        INNER JOIN book_copies bc ON b.book_copy_id = bc.id
        WHERE b.member_id = ?
        ORDER BY b.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$member['id']]);
    $recentBorrowings = $stmt->fetchAll();
} catch (Exception $e) {
    $recentBorrowings = [];
    error_log("Error fetching recent borrowings: " . $e->getMessage());
}

// Ensure all variables are set
$fullName = $user['full_name'] ?? 'User';
$email = $user['email'] ?? '';
$role = $user['role'] ?? 'student';
$phone = $user['phone'] ?? '';
$department = $user['department'] ?? '';
$address = $user['address'] ?? '';
$gender = $user['gender'] ?? '';
$dob = $user['dob'] ?? '';
$profileImage = $user['profile_image'] ?? '';
$academicYear = $user['academic_year'] ?? '';
$classYear = $user['class_year'] ?? '';
$rollNumber = $user['roll_number'] ?? '';
$studentId = $user['student_id'] ?? '';
$position = $user['position'] ?? '';
$staffId = $user['staff_id'] ?? '';
$startedDate = $user['started_date'] ?? '';

$membershipNumber = $member['membership_number'] ?? 'N/A';
$membershipType = $member['membership_type'] ?? 'student';
$rfidCardNumber = $member['rfid_card_number'] ?? '';
$joinDate = $member['join_date'] ?? date('Y-m-d');
$expiryDate = $member['expiry_date'] ?? date('Y-m-d', strtotime('+1 year'));
$borrowLimit = $member['borrow_limit'] ?? 5;
$outstandingFines = $member['outstanding_fines'] ?? 0;
$isVerified = $member['is_verified'] ?? 0;

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-user me-2"></i>My Profile
    </h1>
    <div>
        <span class="badge bg-primary"><?php echo ucfirst($role); ?></span>
        <span class="badge bg-success"><?php echo htmlspecialchars($membershipNumber); ?></span>
        <?php if ($isVerified): ?>
            <span class="badge bg-success">Verified</span>
        <?php else: ?>
            <span class="badge bg-warning">Pending</span>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <!-- Profile Information -->
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Profile Photo</h6>
            </div>
            <div class="card-body text-center">
                <?php if ($profileImage): ?>
                    <img src="<?php echo APP_URL; ?>/<?php echo $profileImage; ?>" 
                         alt="Profile" class="img-fluid rounded-circle" 
                         style="width: 180px; height: 180px; object-fit: cover; border: 5px solid #f8f9fc;">
                <?php else: ?>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                         style="width: 180px; height: 180px; font-size: 72px; border: 5px solid #f8f9fc;">
                        <?php echo strtoupper(substr($fullName, 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <h5 class="mt-3"><?php echo htmlspecialchars($fullName); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($email); ?></p>
                
                <button class="btn btn-outline-primary btn-sm" onclick="showEditProfile()">
                    <i class="fas fa-edit me-1"></i>Edit Profile
                </button>
                <button class="btn btn-outline-warning btn-sm" onclick="showChangePassword()">
                    <i class="fas fa-key me-1"></i>Change Password
                </button>
            </div>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Stats</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Borrowed:</span>
                    <strong><?php echo $borrowStats['total_borrowings'] ?? 0; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Currently Borrowed:</span>
                    <strong><?php echo $borrowStats['current_borrowings'] ?? 0; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Returned:</span>
                    <strong><?php echo $borrowStats['returned_count'] ?? 0; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Borrow Limit:</span>
                    <strong><?php echo $borrowLimit; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Outstanding Fines:</span>
                    <strong class="text-danger"><?php echo number_format($outstandingFines, 2); ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Membership Expiry:</span>
                    <strong><?php echo date('M d, Y', strtotime($expiryDate)); ?></strong>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Personal Information -->
    <div class="col-md-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Personal Information</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Full Name</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($fullName); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Email</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($email); ?></p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Phone</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($phone ?: 'N/A'); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Department</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($department ?: 'N/A'); ?></p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Gender</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($gender ?: 'N/A'); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Date of Birth</label>
                        <p class="fw-bold"><?php echo $dob ? date('M d, Y', strtotime($dob)) : 'N/A'; ?></p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="text-muted small">Address</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($address ?: 'N/A'); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Student/Teacher Specific Information -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <?php echo ucfirst($role); ?> Information
                </h6>
            </div>
            <div class="card-body">
                <?php if ($role === 'student'): ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Academic Year</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($academicYear ?: 'N/A'); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Class Year</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($classYear ?: 'N/A'); ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Roll Number</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($rollNumber ?: 'N/A'); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Student ID</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($studentId ?: 'N/A'); ?></p>
                        </div>
                    </div>
                <?php elseif ($role === 'teacher'): ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Position/Rank</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($position ?: 'N/A'); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Staff ID</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($staffId ?: 'N/A'); ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Started Date</label>
                            <p class="fw-bold"><?php echo $startedDate ? date('M d, Y', strtotime($startedDate)) : 'N/A'; ?></p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">RFID Card Number</label>
                        <p class="fw-bold">
                            <?php if ($rfidCardNumber): ?>
                                <code><?php echo htmlspecialchars($rfidCardNumber); ?></code>
                            <?php else: ?>
                                <span class="text-muted">Not assigned</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Member Since</label>
                        <p class="fw-bold"><?php echo date('M d, Y', strtotime($joinDate)); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Borrowings -->
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Recent Borrowings</h6>
                <a href="<?php echo APP_URL; ?>/views/borrow/my_borrowings.php" class="btn btn-sm btn-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recentBorrowings)): ?>
                    <p class="text-center text-muted my-3">No borrowing history</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Borrow Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBorrowings as $borrow): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($borrow['book_title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></td>
                                        <td>
                                            <?php echo date('M d, Y', strtotime($borrow['due_date'])); ?>
                                            <?php if ($borrow['is_overdue'] && $borrow['status'] != 'returned'): ?>
                                                <span class="badge bg-danger"><?php echo $borrow['days_overdue']; ?> days overdue</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo getStatusBadge($borrow['status']); ?></td>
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

<!-- ✅ Edit Profile Modal - WITH PHOTO UPLOAD -->
<div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <!-- ✅ Add enctype="multipart/form-data" for file upload -->
            <form id="editProfileForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    
                    <!-- ✅ Profile Photo Upload -->
                    <h6 class="text-primary mb-3">Profile Photo</h6>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <div class="text-center mb-3">
                                <?php if ($profileImage): ?>
                                    <img id="photoPreview" src="<?php echo APP_URL; ?>/<?php echo $profileImage; ?>" 
                                         alt="Profile" class="rounded-circle" 
                                         style="width: 120px; height: 120px; object-fit: cover; border: 3px solid #4e73df;">
                                <?php else: ?>
                                    <div id="photoPreview" class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                         style="width: 120px; height: 120px; font-size: 48px; border: 3px solid #4e73df;">
                                        <?php echo strtoupper(substr($fullName, 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Change Profile Photo</label>
                                <input type="file" name="profile_image" id="profileImageInput" 
                                       class="form-control" accept="image/*">
                                <small class="text-muted">Supported: JPG, PNG, GIF, WEBP (Max 2MB)</small>
                            </div>
                            <?php if ($profileImage): ?>
                                <button type="button" class="btn btn-sm btn-danger" onclick="removePhoto()">
                                    <i class="fas fa-trash me-1"></i>Remove Photo
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr>
                    
                    <h6 class="text-primary mb-3">Personal Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required">Full Name</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($fullName); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($phone); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $gender == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $gender == 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $gender == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="dob" class="form-control" value="<?php echo $dob; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" class="form-control" 
                                   value="<?php echo htmlspecialchars($department); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($address); ?></textarea>
                        </div>
                    </div>

                    <!-- Student Specific Fields -->
                    <?php if ($role === 'student'): ?>
                        <hr>
                        <h6 class="text-success mb-3">Student Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Academic Year</label>
                                <select name="academic_year" class="form-select">
                                    <option value="">Select Academic Year</option>
                                    <option value="2024-2025" <?php echo $academicYear == '2024-2025' ? 'selected' : ''; ?>>2024-2025</option>
                                    <option value="2025-2026" <?php echo $academicYear == '2025-2026' ? 'selected' : ''; ?>>2025-2026</option>
                                    <option value="2026-2027" <?php echo $academicYear == '2026-2027' ? 'selected' : ''; ?>>2026-2027</option>
                                    <option value="2027-2028" <?php echo $academicYear == '2027-2028' ? 'selected' : ''; ?>>2027-2028</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Class Year</label>
                                <input type="text" name="class_year" class="form-control" 
                                       value="<?php echo htmlspecialchars($classYear); ?>" placeholder="e.g., V-CEIT">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Roll Number</label>
                                <input type="text" name="roll_number" class="form-control" 
                                       value="<?php echo htmlspecialchars($rollNumber); ?>" placeholder="e.g., V-CEIT-1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Student ID</label>
                                <input type="text" name="student_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($studentId); ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Teacher Specific Fields -->
                    <?php if ($role === 'teacher'): ?>
                        <hr>
                        <h6 class="text-info mb-3">Teacher Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Position/Rank</label>
                                <select name="position" class="form-select">
                                    <option value="">Select Position</option>
                                    <option value="Lecturer" <?php echo $position == 'Lecturer' ? 'selected' : ''; ?>>Lecturer</option>
                                    <option value="Assistant Professor" <?php echo $position == 'Assistant Professor' ? 'selected' : ''; ?>>Assistant Professor</option>
                                    <option value="Associate Professor" <?php echo $position == 'Associate Professor' ? 'selected' : ''; ?>>Associate Professor</option>
                                    <option value="Professor" <?php echo $position == 'Professor' ? 'selected' : ''; ?>>Professor</option>
                                    <option value="Instructor" <?php echo $position == 'Instructor' ? 'selected' : ''; ?>>Instructor</option>
                                    <option value="Senior Staff" <?php echo $position == 'Senior Staff' ? 'selected' : ''; ?>>Senior Staff</option>
                                    <option value="Staff" <?php echo $position == 'Staff' ? 'selected' : ''; ?>>Staff</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Staff ID</label>
                                <input type="text" name="staff_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($staffId); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Started Date</label>
                                <input type="date" name="started_date" class="form-control" 
                                       value="<?php echo $startedDate; ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- RFID Card - Read Only -->
                    <hr>
                    <h6 class="text-warning mb-3">Library Card Information</h6>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">RFID Card Number</label>
                            <div class="input-group">
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($rfidCardNumber ?: 'Not assigned'); ?>" 
                                       readonly disabled style="background-color: #f8f9fa;">
                                <span class="input-group-text bg-warning text-white">
                                    <i class="fas fa-lock"></i>
                                </span>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1 text-warning"></i>
                                <strong>RFID card can only be updated by librarian.</strong>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="changePasswordForm">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8">
                        <small class="text-muted">Minimum 8 characters</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showEditProfile() {
    $('#editProfileModal').modal('show');
}

function showChangePassword() {
    $('#changePasswordModal').modal('show');
}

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
                preview.html('<img src="' + e.target.result + '" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover; border: 3px solid #4e73df;">');
            }
        };
        reader.readAsDataURL(file);
    }
});

// ✅ Remove photo function
function removePhoto() {
    Swal.fire({
        title: 'Remove Photo?',
        text: 'Are you sure you want to remove your profile photo?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, remove it!'
    }).then((result) => {
        if (result.isConfirmed) {
            // Add a hidden field to indicate photo removal
            $('<input>').attr({
                type: 'hidden',
                name: 'remove_photo',
                value: '1'
            }).appendTo('#editProfileForm');
            
            // Update preview
            const preview = $('#photoPreview');
            const name = '<?php echo strtoupper(substr($fullName, 0, 1)); ?>';
            preview.html('<div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" style="width: 120px; height: 120px; font-size: 48px; border: 3px solid #4e73df;">' + name + '</div>');
            
            Swal.fire({
                icon: 'success',
                title: 'Photo will be removed on save',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}

// ✅ Edit Profile Form Submission - WITH FILE UPLOAD
$('#editProfileForm').on('submit', function(e) {
    e.preventDefault();
    
    // Use FormData for file upload
    const formData = new FormData(this);
    
    Swal.fire({
        title: 'Updating Profile...',
        text: 'Please wait while we update your profile.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: APP_URL + '/api/profile/update.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': CSRF_TOKEN
        },
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Profile Updated!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: response.message || 'Failed to update profile'
                });
            }
        },
        error: function(xhr) {
            let message = 'Failed to update profile';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message
            });
        }
    });
});

// Change Password Form Submission
$('#changePasswordForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = $(this).serialize();
    const newPass = $('input[name="new_password"]').val();
    const confirmPass = $('input[name="confirm_password"]').val();
    
    if (newPass !== confirmPass) {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'New passwords do not match'
        });
        return;
    }
    
    if (newPass.length < 8) {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Password must be at least 8 characters'
        });
        return;
    }
    
    Swal.fire({
        title: 'Changing Password...',
        text: 'Please wait while we update your password.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: APP_URL + '/api/auth/change-password.php',
        method: 'POST',
        data: formData,
        headers: {
            'X-CSRF-TOKEN': CSRF_TOKEN
        },
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Password Changed!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    $('#changePasswordModal').modal('hide');
                    $('input[name="current_password"]').val('');
                    $('input[name="new_password"]').val('');
                    $('input[name="confirm_password"]').val('');
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: response.message || 'Failed to change password'
                });
            }
        },
        error: function(xhr) {
            let message = 'Failed to change password';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message
            });
        }
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>