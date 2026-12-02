<?php

/**
 * My Borrowings - User's borrowed books with Renew feature
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Setting.php';

$page_title = 'My Borrowings';
$active_page = 'my_borrowings';

require_login();

// Get current user's member record
$memberModel = new Member();
$member = $memberModel->getByUserId($_SESSION['user_id']);

if (!$member) {
    $_SESSION['flash_error'] = 'Member record not found. Please contact librarian.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$borrowModel = new Borrow();
$settingModel = new Setting();

// Get settings
$maxRenewals = $settingModel->getMaxRenewals();
$borrowDays = $settingModel->getMaxBorrowDays();
// Get fine settings
$finePerDay = $settingModel->getFinePerDay();
$gracePeriod = $settingModel->getGracePeriod();
$maxFineAmount = $settingModel->getMaxFineAmount();

// Get borrowings
$borrowings = $borrowModel->getMemberBorrowings($member['id']);
$activeBorrowings = array_filter($borrowings, function ($b) {
    return in_array($b['status'], ['borrowed', 'renewed']);
});
$historyBorrowings = array_filter($borrowings, function ($b) {
    return in_array($b['status'], ['returned', 'lost', 'damaged']);
});

ob_start();
?>

<div class="container-fluid">
    <!-- Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-hand-holding me-2"></i>My Borrowings
        </h1>
        <div>
            <span class="badge bg-primary me-2"><?php echo count($activeBorrowings); ?> Active</span>
            <span class="badge bg-secondary"><?php echo count($historyBorrowings); ?> History</span>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $_SESSION['flash_success'];
            unset($_SESSION['flash_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $_SESSION['flash_error'];
            unset($_SESSION['flash_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Member Info Card -->
    <div class="card shadow mb-4 border-left-primary">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <small class="text-muted">Membership No.</small>
                    <div><code><?php echo htmlspecialchars($member['membership_number']); ?></code></div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Type</small>
                    <div><strong><?php echo ucfirst($member['membership_type']); ?></strong></div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Borrowed</small>
                    <div>
                        <span class="badge bg-info">
                            <?php echo $member['current_borrowed']; ?> / <?php echo $member['borrow_limit']; ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Outstanding Fines</small>
                    <div>
                        <?php if ($member['outstanding_fines'] > 0): ?>
                            <span class="text-danger fw-bold">
                                <?php echo formatCurrency($member['outstanding_fines']); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-success"><?php echo formatCurrency(0); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Borrowings -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-clock me-2"></i>Currently Borrowed
            </h6>
            <small class="text-muted">
                Max renewals: <strong><?php echo $maxRenewals; ?></strong>
            </small>
        </div>
        <div class="card-body">
            <?php if (count($activeBorrowings) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Copy</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Days Left</th>
                                <th>Renewals</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeBorrowings as $borrow): ?>
                                <?php
                                // to calculate due date
                                $today = new DateTime(date('Y-m-d'));
                                $dueDate = new DateTime($borrow['due_date']);
                                $diff = $today->diff($dueDate);

                                // due date is negative int if overdue
                                $daysLeft = $diff->invert ? -$diff->days : $diff->days;

                                $isOverdue = $daysLeft < 0;
                                $renewalCount = (int)($borrow['renewal_count'] ?? 0);
                                $canRenew = !$isOverdue
                                    && $renewalCount < $maxRenewals
                                    && in_array($borrow['status'], ['borrowed', 'renewed']);

                                    // Calculate estimated fine if overdue
                                $estimatedFine = 0;
                                if ($isOverdue) {
                                    $daysOverdue = abs($daysLeft);
                                    $chargeableDays = max(0, $daysOverdue - $gracePeriod);
                                    $estimatedFine = $chargeableDays * $finePerDay;
                                    
                                    // Max Fine Limit
                                    if ($estimatedFine > $maxFineAmount) {
                                        $estimatedFine = $maxFineAmount;
                                    }
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($borrow['book_title']); ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            ISBN: <?php echo htmlspecialchars($borrow['isbn'] ?? 'N/A'); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($borrow['copy_number'] ?? $borrow['copy_barcode'] ?? 'N/A'); ?></code>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($borrow['borrow_date'])); ?></td>
                                    <td>
                                        <strong><?php echo date('d M Y', strtotime($borrow['due_date'])); ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($isOverdue): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Borrowed</span>
                                        <?php endif; ?>
                                        <?php if ($isOverdue && $estimatedFine > 0): ?>
                                            <br>
                                            <small class="text-danger fw-bold mt-1 d-inline-block">
                                                Fine: <?php echo number_format($estimatedFine); ?> ကျပ်
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isOverdue): ?>
                                            <span class="text-danger fw-bold">
                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                <?php echo abs($daysLeft); ?> days overdue
                                            </span>
                                        <?php elseif ($daysLeft == 0): ?>
                                            <span class="text-danger fw-bold">
                                                <i class="fas fa-clock me-1"></i>
                                                Due Today
                                            </span>
                                        <?php elseif ($daysLeft <= 3): ?>
                                            <span class="text-warning fw-bold">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo $daysLeft; ?> days left
                                            </span>
                                        <?php else: ?>
                                            <span class="text-success">
                                                <?php echo $daysLeft; ?> days left
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $renewalCount >= $maxRenewals ? 'bg-danger' : 'bg-info'; ?>">
                                            <?php echo $renewalCount; ?> / <?php echo $maxRenewals; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($canRenew): ?>
                                            <button class="btn btn-sm btn-primary renew-book-btn"
                                                data-id="<?php echo $borrow['id']; ?>"
                                                data-title="<?php echo htmlspecialchars($borrow['book_title']); ?>"
                                                data-renewals="<?php echo $renewalCount; ?>"
                                                data-max-renewals="<?php echo $maxRenewals; ?>"
                                                data-days="<?php echo $borrowDays; ?>">
                                                <i class="fas fa-sync-alt me-1"></i>Renew
                                            </button>
                                        <?php elseif ($isOverdue): ?>
                                            <button class="btn btn-sm btn-secondary" disabled
                                                title="Please return the book first">
                                                <i class="fas fa-ban me-1"></i>Overdue
                                            </button>
                                        <?php elseif ($renewalCount >= $maxRenewals): ?>
                                            <button class="btn btn-sm btn-secondary" disabled
                                                title="Maximum renewals reached">
                                                <i class="fas fa-ban me-1"></i>Max
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-secondary" disabled>
                                                <i class="fas fa-ban me-1"></i>N/A
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No active borrowings</h5>
                    <p class="text-muted small">Visit the library to borrow books</p>
                    <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-primary btn-sm mt-2">
                        <i class="fas fa-search me-1"></i>Browse Books
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Borrowing History -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-history me-2"></i>Borrowing History
            </h6>
        </div>
        <div class="card-body">
            <?php if (count($historyBorrowings) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Copy</th>
                                <th>Borrow Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historyBorrowings as $borrow): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($borrow['book_title']); ?></strong>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($borrow['copy_number'] ?? 'N/A'); ?>
                                        </small>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($borrow['borrow_date'])); ?></td>
                                    <td>
                                        <?php echo $borrow['return_date']
                                            ? date('d M Y', strtotime($borrow['return_date']))
                                            : '-'; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'returned' => 'success',
                                            'lost' => 'danger',
                                            'damaged' => 'warning'
                                        ];
                                        $color = $statusColors[$borrow['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>">
                                            <?php echo ucfirst($borrow['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                    <p class="text-muted">No borrowing history yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Renew Book
        $('.renew-book-btn').on('click', function() {
            const $btn = $(this);
            const borrowId = $btn.data('id');
            const bookTitle = $btn.data('title');
            const currentRenewals = $btn.data('renewals');
            const maxRenewals = $btn.data('max-renewals');
            const days = $btn.data('days');

            Swal.fire({
                title: 'Renew Book?',
                html: `
                <div class="text-start">
                    <p class="mb-2"><strong>${bookTitle}</strong></p>
                    <hr>
                    <p class="small mb-1">
                        <strong>Current renewal:</strong> 
                        ${currentRenewals} / ${maxRenewals}
                    </p>
                    <p class="small mb-1">
                        <strong>Next renewal:</strong> 
                        ${currentRenewals + 1} / ${maxRenewals}
                    </p>
                    <p class="small mb-0 text-primary">
                        <i class="fas fa-info-circle"></i>
                        Due date will be extended by ${days} days
                    </p>
                </div>
            `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-sync-alt"></i> Yes, renew it!',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#4e73df',
                cancelButtonColor: '#858796',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Renewing...',
                        text: 'Please wait',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.ajax({
                        url: APP_URL + '/api/borrow/renew.php?id=' + borrowId,
                        // url: APP_URL + '/api/borrow/renew.php?id=' + borrowId + '/renew',
                        method: 'POST',
                        data: {
                            _method: 'PUT',
                            csrf_token: CSRF_TOKEN
                        },
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        dataType: 'json',
                        success: function(response) {
                            Swal.close();

                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Renewed!',
                                    html: `
                                    <p>${response.message}</p>
                                    <hr>
                                    <p class="small mb-1">
                                        <strong>New Due Date:</strong> 
                                        <span class="text-success">${response.data.new_due_date}</span>
                                    </p>
                                    <p class="small mb-0">
                                        <strong>Renewal:</strong> 
                                        ${response.data.renewal_count} / ${response.data.max_renewals}
                                    </p>
                                `,
                                    timer: 3000,
                                    showConfirmButton: true,
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload(true);
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Cannot Renew',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.close();

                            let message = 'Failed to renew book';
                            try {
                                const response = JSON.parse(xhr.responseText);
                                if (response.message) {
                                    message = response.message;
                                }
                            } catch (e) {
                                console.error('Parse error:', e);
                            }

                            Swal.fire({
                                icon: 'error',
                                title: 'Error ' + xhr.status,
                                text: message
                            });
                        }
                    });
                }
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>