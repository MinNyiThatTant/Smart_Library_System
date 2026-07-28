<?php
/**
 * Notification API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Notification.php';

class NotificationAPI {
    private $notificationModel;
    
    public function __construct() {
        $this->notificationModel = new Notification();
        require_login();
    }
    
    /**
     * Get notifications
     */
    public function getNotifications() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $userId = get_user_id();
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
            $unreadOnly = isset($_GET['unread']) && $_GET['unread'] === 'true';
            
            if ($unreadOnly) {
                $notifications = $this->notificationModel->getAll($userId, $limit, $offset);
                $notifications = array_filter($notifications, function($n) {
                    return !$n['is_read'];
                });
                $total = $this->notificationModel->getCount($userId, true);
            } else {
                $notifications = $this->notificationModel->getAll($userId, $limit, $offset);
                $total = $this->notificationModel->getCount($userId);
            }
            
            jsonResponse([
                'success' => true,
                'data' => array_values($notifications),
                'total' => $total,
                'unread_count' => $this->notificationModel->getUnreadCount($userId)
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get single notification
     */
    public function getNotification($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $notification = $this->notificationModel->getById($id);
            if (!$notification) {
                errorResponse('Notification not found', 404);
            }
            
            // Check if user has access
            $userId = get_user_id();
            if ($notification['user_id'] && $notification['user_id'] != $userId) {
                errorResponse('Access denied', 403);
            }
            
            jsonResponse([
                'success' => true,
                'data' => $notification
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create notification
     */
    public function createNotification() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $data = [
                'user_id' => $_POST['user_id'] ?? null,
                'member_id' => $_POST['member_id'] ?? null,
                'title' => $_POST['title'] ?? '',
                'message' => $_POST['message'] ?? '',
                'type' => $_POST['type'] ?? 'info',
                'priority' => $_POST['priority'] ?? 'medium',
                'link' => $_POST['link'] ?? null
            ];
            
            if (empty($data['title']) || empty($data['message'])) {
                errorResponse('Title and message are required', 400);
            }
            
            $result = $this->notificationModel->create($data);
            if ($result) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Notification created successfully'
                ]);
            } else {
                errorResponse('Failed to create notification', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $notification = $this->notificationModel->getById($id);
            if (!$notification) {
                errorResponse('Notification not found', 404);
            }
            
            // Check if user has access
            $userId = get_user_id();
            if ($notification['user_id'] && $notification['user_id'] != $userId) {
                errorResponse('Access denied', 403);
            }
            
            $result = $this->notificationModel->markAsRead($id);
            if ($result) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Notification marked as read'
                ]);
            } else {
                errorResponse('Failed to mark notification as read', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Mark all notifications as read
     */
    public function markAllAsRead() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $userId = get_user_id();
            $result = $this->notificationModel->markAllAsRead($userId);
            
            jsonResponse([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete notification
     */
    public function deleteNotification($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $notification = $this->notificationModel->getById($id);
            if (!$notification) {
                errorResponse('Notification not found', 404);
            }
            
            // Check if user has access
            $userId = get_user_id();
            if ($notification['user_id'] && $notification['user_id'] != $userId) {
                errorResponse('Access denied', 403);
            }
            
            $result = $this->notificationModel->delete($id);
            if ($result) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Notification deleted successfully'
                ]);
            } else {
                errorResponse('Failed to delete notification', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get unread count
     */
    public function getUnreadCount() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $userId = get_user_id();
            $count = $this->notificationModel->getUnreadCount($userId);
            
            jsonResponse([
                'success' => true,
                'data' => ['unread_count' => $count]
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
}