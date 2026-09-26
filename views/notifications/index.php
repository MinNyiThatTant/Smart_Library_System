<?php
/**
 * Notifications Page
 */
$page_title = 'Notifications';
$active_page = 'notifications';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Notification.php';

require_login();

$notifModel = new Notification();
$userId = get_user_id();
$notifications = $notifModel->getUserNotifications($userId, 100);
$unreadCount = $notifModel->getUnreadCount($userId);

// ✅ Type mappings
$typeColors = [
    'info' => 'primary',
    'success' => 'success',
    'warning' => 'warning',
    'error' => 'danger'
];

$typeIcons = [
    'info' => 'info-circle',
    'success' => 'check-circle',
    'warning' => 'exclamation-triangle',
    'error' => 'times-circle'
];

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-bell me-2"></i>Notifications
        <?php if ($unreadCount > 0): ?>
            <span class="badge bg-danger" id="unreadBadge"><?php echo $unreadCount; ?> unread</span>
        <?php endif; ?>
    </h1>
    <div>
        <?php if ($unreadCount > 0): ?>
            <button class="btn btn-primary" onclick="markAllRead()">
                <i class="fas fa-check-double me-2"></i>Mark All Read
            </button>
        <?php endif; ?>
        <button class="btn btn-danger" onclick="deleteAllRead()">
            <i class="fas fa-trash me-2"></i>Delete All Read
        </button>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3 opacity-50"></i>
                <h5 class="text-muted">No notifications</h5>
                <p class="text-muted small">You're all caught up!</p>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush" id="notificationList">
                <?php foreach ($notifications as $n): 
                    $color = $typeColors[$n['type']] ?? 'secondary';
                    $icon = $typeIcons[$n['type']] ?? 'bell';
                ?>
                    <div class="list-group-item <?php echo !$n['is_read'] ? 'bg-light' : ''; ?>" 
                         data-id="<?php echo $n['id']; ?>"
                         id="notif-<?php echo $n['id']; ?>">
                        <div class="d-flex w-100 justify-content-between align-items-start">
                            <div class="d-flex flex-grow-1">
                                <div class="me-3">
                                    <div class="rounded-circle bg-<?php echo $color; ?> text-white d-flex align-items-center justify-content-center"
                                         style="width: 45px; height: 45px; flex-shrink: 0;">
                                        <i class="fas fa-<?php echo $icon; ?>"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">
                                        <?php echo htmlspecialchars($n['title']); ?>
                                        <?php if (!$n['is_read']): ?>
                                            <span class="badge bg-danger ms-1">NEW</span>
                                        <?php endif; ?>
                                    </h6>
                                    <p class="mb-1 small text-muted">
                                        <?php echo htmlspecialchars($n['message']); ?>
                                    </p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('M d, Y h:i A', strtotime($n['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                            <div class="ms-2" style="flex-shrink: 0;">
                                <?php if ($n['link']): ?>
                                    <a href="<?php echo APP_URL . $n['link']; ?>" 
                                       class="btn btn-sm btn-outline-primary" 
                                       onclick="markRead(<?php echo $n['id']; ?>)"
                                       title="View">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (!$n['is_read']): ?>
                                    <button class="btn btn-sm btn-outline-success" 
                                            onclick="markRead(<?php echo $n['id']; ?>, true)"
                                            title="Mark as read">
                                        <i class="fas fa-check"></i>
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteNotification(<?php echo $n['id']; ?>)"
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// ============================================
// ✅ Mark single notification as read
// ============================================
function markRead(id, reload) {
    $.ajax({
        url: APP_URL + '/api/notifications/mark-read.php',
        method: 'POST',
        data: { 
            id: id, 
            csrf_token: CSRF_TOKEN 
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        dataType: 'json',
        success: function(response) {
            if (response.success && reload) {
                location.reload();
            }
        }
    });
}

// ============================================
// ✅ Mark all as read
// ============================================
function markAllRead() {
    Swal.fire({
        title: 'Mark all as read?',
        text: 'All notifications will be marked as read.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, mark all',
        confirmButtonColor: '#4e73df',
        cancelButtonText: 'Cancel'
    }).then((r) => {
        if (r.isConfirmed) {
            Swal.fire({
                title: 'Marking...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            $.ajax({
                url: APP_URL + '/api/notifications/mark-read.php',
                method: 'POST',
                data: { 
                    all: 1, 
                    csrf_token: CSRF_TOKEN 
                },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Marked!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.close();
                    Swal.fire('Error', 'Failed to mark all read', 'error');
                }
            });
        }
    });
}

// ============================================
// ✅ Delete single notification
// ============================================
function deleteNotification(id) {
    Swal.fire({
        title: 'Delete notification?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        confirmButtonColor: '#d33',
        cancelButtonText: 'Cancel'
    }).then((r) => {
        if (r.isConfirmed) {
            $.ajax({
                url: APP_URL + '/api/notifications/delete.php',
                method: 'POST',
                data: { 
                    id: id, 
                    csrf_token: CSRF_TOKEN 
                },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // ✅ Remove from UI — no reload
                        $('#notif-' + id).fadeOut(300, function() {
                            $(this).remove();
                            
                            // ✅ Check if empty
                            if ($('#notificationList').children().length === 0) {
                                location.reload();
                            }
                        });
                        
                        // ✅ Update unread count
                        updateUnreadCount();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            timer: 1000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Failed to delete', 'error');
                }
            });
        }
    });
}

// ============================================
// ✅ Delete all read notifications
// ============================================
function deleteAllRead() {
    Swal.fire({
        title: 'Delete all read?',
        text: 'All read notifications will be permanently deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        confirmButtonColor: '#d33',
        cancelButtonText: 'Cancel'
    }).then((r) => {
        if (r.isConfirmed) {
            Swal.fire({
                title: 'Deleting...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            $.ajax({
                url: APP_URL + '/api/notifications/delete.php',
                method: 'POST',
                data: { 
                    all_read: 1, 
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
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.close();
                    Swal.fire('Error', 'Failed to delete', 'error');
                }
            });
        }
    });
}

// ============================================
// ✅ Update unread count (helper)
// ============================================
function updateUnreadCount() {
    $.ajax({
        url: APP_URL + '/api/notifications/index.php?unread=1&limit=1',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const count = response.unread_count;
                const badge = $('#unreadBadge');
                
                if (count > 0) {
                    badge.text(count + ' unread');
                } else {
                    badge.remove();
                }
            }
        }
    });
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>