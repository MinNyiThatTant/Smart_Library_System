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

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-bell me-2"></i>Notifications
        <?php if ($unreadCount > 0): ?>
            <span class="badge bg-danger"><?php echo $unreadCount; ?> unread</span>
        <?php endif; ?>
    </h1>
    <div>
        <?php if ($unreadCount > 0): ?>
            <button class="btn btn-primary" onclick="markAllRead()">
                <i class="fas fa-check-double me-2"></i>Mark All Read
            </button>
        <?php endif; ?>
        <button class="btn btn-danger" onclick="deleteAllRead()">
            <i class="fas fa-trash me-2"></i>Delete Read
        </button>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3 opacity-50"></i>
                <h5 class="text-muted">No notifications</h5>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush" id="notificationList">
                <?php foreach ($notifications as $n): 
                    $typeColors = [
                        'info' => 'primary',
                        'success' => 'success',
                        'warning' => 'warning',
                        'danger' => 'danger'
                    ];
                    $color = $typeColors[$n['type']] ?? 'secondary';
                ?>
                    <div class="list-group-item <?php echo !$n['is_read'] ? 'bg-light' : ''; ?>" 
                         data-id="<?php echo $n['id']; ?>">
                        <div class="d-flex w-100 justify-content-between">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="rounded-circle bg-<?php echo $color; ?> text-white d-flex align-items-center justify-content-center"
                                         style="width: 40px; height: 40px;">
                                        <i class="fas fa-<?php echo $n['icon'] ?? 'bell'; ?>"></i>
                                    </div>
                                </div>
                                <div>
                                    <h6 class="mb-1">
                                        <?php echo htmlspecialchars($n['title']); ?>
                                        <?php if (!$n['is_read']): ?>
                                            <span class="badge bg-danger ms-1">NEW</span>
                                        <?php endif; ?>
                                    </h6>
                                    <p class="mb-1 small">
                                        <?php echo htmlspecialchars($n['message']); ?>
                                    </p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('M d, Y h:i A', strtotime($n['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                            <div>
                                <?php if ($n['link']): ?>
                                    <a href="<?php echo APP_URL . $n['link']; ?>" 
                                       class="btn btn-sm btn-outline-primary" 
                                       onclick="markRead(<?php echo $n['id']; ?>)">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteNotification(<?php echo $n['id']; ?>)">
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
function markRead(id) {
    $.ajax({
        url: APP_URL + '/api/notifications/mark-read.php',
        method: 'POST',
        data: { id: id, csrf_token: CSRF_TOKEN },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }
    });
}

function markAllRead() {
    Swal.fire({
        title: 'Mark all as read?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes'
    }).then((r) => {
        if (r.isConfirmed) {
            $.ajax({
                url: APP_URL + '/api/notifications/mark-read.php',
                method: 'POST',
                data: { all: 1, csrf_token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: () => location.reload()
            });
        }
    });
}

function deleteNotification(id) {
    Swal.fire({
        title: 'Delete notification?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        confirmButtonColor: '#d33'
    }).then((r) => {
        if (r.isConfirmed) {
            $.ajax({
                url: APP_URL + '/api/notifications/delete.php',
                method: 'POST',
                data: { id: id, csrf_token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: () => location.reload()
            });
        }
    });
}

function deleteAllRead() {
    Swal.fire({
        title: 'Delete all read notifications?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        confirmButtonColor: '#d33'
    }).then((r) => {
        if (r.isConfirmed) {
            $.ajax({
                url: APP_URL . '/api/notifications/delete.php',
                method: 'POST',
                data: { all_read: 1, csrf_token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: () => location.reload()
            });
        }
    });
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>