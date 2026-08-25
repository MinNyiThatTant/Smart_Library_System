<?php
/**
 * View Member Details
 */
$page_title = 'View Member';
$active_page = 'members';

// ✅ Add required includes
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Borrow.php';

require_login();

// Only admins and librarians can view members
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to view member details.';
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
$borrowModel = new Borrow();

// ✅ Use getById() - it already joins with users table
$member = $memberModel->getById($memberId);

if (!$member) {
    $_SESSION['flash_error'] = 'Member not found.';
    header('Location: ' . APP_URL . '/views/members/index.php');
    exit;
}

// Get borrow history
$borrowings = $borrowModel->getAll(null, null, ['member_id' => $memberId]);

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Member Details</h1>
    <div>
        <!-- <a href="<?php echo APP_URL; ?>/views/members/edit.php?id=<?php echo $member['id']; ?>" class="btn btn-warning">
            <i class="fas fa-edit me-2"></i>Edit
        </a> -->
        <a href="<?php echo APP_URL; ?>/views/members/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Profile</h6>
            </div>
            <div class="card-body text-center">
                <?php if (!empty($member['profile_image'])): ?>
                    <img src="<?php echo APP_URL; ?>/<?php echo $member['profile_image']; ?>" 
                         alt="Profile" class="img-fluid rounded-circle" 
                         style="width: 150px; height: 150px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                         style="width: 150px; height: 150px; font-size: 60px;">
                        <?php echo strtoupper(substr($member['full_name'] ?? 'U', 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <h5 class="mt-3"><?php echo htmlspecialchars($member['full_name'] ?? 'Unknown'); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($member['email'] ?? ''); ?></p>
                <p>
                    <span class="badge bg-primary"><?php echo ucfirst($member['membership_type'] ?? 'N/A'); ?></span>
                    <?php if ($member['is_verified'] ?? 0): ?>
                        <span class="badge bg-success">Verified</span>
                    <?php else: ?>
                        <span class="badge bg-warning">Pending</span>
                    <?php endif; ?>
                    <?php if ($member['is_active'] ?? 1): ?>
                        <span class="badge bg-secondary">Active</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Inactive</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Member Information</h6>
            </div>
            <div class="card-body">
                <p><strong>Membership Number:</strong> <?php echo htmlspecialchars($member['membership_number'] ?? ''); ?></p>
                <p><strong>Join Date:</strong> <?php echo !empty($member['join_date']) ? date('M d, Y', strtotime($member['join_date'])) : 'N/A'; ?></p>
                <p><strong>Expiry Date:</strong> <?php echo !empty($member['expiry_date']) ? date('M d, Y', strtotime($member['expiry_date'])) : 'N/A'; ?></p>
                <p><strong>Borrow Limit:</strong> <?php echo $member['borrow_limit'] ?? 5; ?></p>
                <p><strong>Current Borrowed:</strong> <?php echo $member['current_borrowed'] ?? 0; ?></p>
                <p><strong>Total Borrowed:</strong> <?php echo $member['total_borrowed'] ?? 0; ?></p>
                <p><strong>Outstanding Fines:</strong> <?php echo number_format($member['outstanding_fines'] ?? 0, 2); ?></p>
                <p><strong>RFID Card:</strong> 
                    <?php if (!empty($member['rfid_card_number'])): ?>
                        <code><?php echo htmlspecialchars($member['rfid_card_number']); ?></code>
                    <?php else: ?>
                        <span class="text-muted">Not assigned</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <!-- Personal Information -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Personal Information</h6>
            </div>
            <div class="card-body">
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($member['department'] ?? 'N/A'); ?></p>
                <p><strong>Gender:</strong> <?php echo htmlspecialchars($member['gender'] ?? 'N/A'); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo !empty($member['dob']) ? date('M d, Y', strtotime($member['dob'])) : 'N/A'; ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($member['address'] ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Student/Teacher Specific Information -->
        <?php if (($member['role'] ?? '') === 'student'): ?>
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-success">Student Information</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Academic Year:</strong> <?php echo htmlspecialchars($member['academic_year'] ?? 'N/A'); ?></p>
                        <p><strong>Class Year:</strong> <?php echo htmlspecialchars($member['class_year'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($member['roll_number'] ?? 'N/A'); ?></p>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($member['student_id'] ?? 'N/A'); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (($member['role'] ?? '') === 'teacher'): ?>
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-info">Teacher Information</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Position/Rank:</strong> <?php echo htmlspecialchars($member['position'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Staff ID:</strong> <?php echo htmlspecialchars($member['staff_id'] ?? 'N/A'); ?></p>
                    </div>
                </div>
                <p><strong>Started Date:</strong> <?php echo !empty($member['started_date']) ? date('M d, Y', strtotime($member['started_date'])) : 'N/A'; ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Borrowing History -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Borrowing History</h6>
            </div>
            <div class="card-body">
                <?php if (empty($borrowings)): ?>
                    <p class="text-center text-muted">No borrowing history</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Borrow Date</th>
                                    <th>Due Date</th>
                                    <th>Return Date</th>
                                    <th>Status</th>
                                    <th>Fine</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($borrowings as $borrow): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($borrow['book_title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($borrow['due_date'])); ?></td>
                                        <td><?php echo $borrow['return_date'] ? date('M d, Y', strtotime($borrow['return_date'])) : '-'; ?></td>
                                        <td><?php echo getStatusBadge($borrow['status']); ?></td>
                                        <td><?php echo number_format($borrow['fine_amount'] ?? 0, 2); ?></td>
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

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>