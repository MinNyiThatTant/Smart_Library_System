<?php
/**
 * Notification Model
 */

class Notification {
    private $db;
    private $table = 'notifications';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * ✅ Create notification
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (user_id, type, title, message, link, icon) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $data['user_id'],
            $data['type'] ?? 'info',
            $data['title'],
            $data['message'],
            $data['link'] ?? null,
            $data['icon'] ?? 'bell'
        ]);
        
        if ($result) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    /**
     * ✅ Create for multiple users
     */
    public function createForMultiple($userIds, $data) {
        $count = 0;
        foreach ($userIds as $userId) {
            $data['user_id'] = $userId;
            if ($this->create($data)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * ✅ Create for all admins
     */
    public function notifyAdmins($data) {
        $stmt = $this->db->query("
            SELECT id FROM users 
            WHERE role IN ('super_admin', 'admin', 'librarian') 
              AND is_active = 1
        ");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return $this->createForMultiple($userIds, $data);
    }

    /**
     * ✅ Get user notifications
     */
    public function getUserNotifications($userId, $limit = 20, $unreadOnly = false) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE user_id = ?";
        
        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Get unread count
     */
    public function getUnreadCount($userId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM {$this->table} 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * ✅ Mark as read
     */
    public function markAsRead($id, $userId) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} 
            SET is_read = 1, read_at = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * ✅ Mark all as read
     */
    public function markAllAsRead($userId) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} 
            SET is_read = 1, read_at = NOW() 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        return $stmt->rowCount();
    }

    /**
     * ✅ Delete notification
     */
    public function delete($id, $userId) {
        $stmt = $this->db->prepare("
            DELETE FROM {$this->table} 
            WHERE id = ? AND user_id = ?
        ");
        return $stmt->execute([$id, $userId]);
    }

    /**
     * ✅ Delete all read
     */
    public function deleteAllRead($userId) {
        $stmt = $this->db->prepare("
            DELETE FROM {$this->table} 
            WHERE user_id = ? AND is_read = 1
        ");
        $stmt->execute([$userId]);
        return $stmt->rowCount();
    }

    /**
     * ✅ Delete old notifications (30+ days)
     */
    public function deleteOld($days = 30) {
        $stmt = $this->db->prepare("
            DELETE FROM {$this->table} 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        $stmt->execute([$days]);
        return $stmt->rowCount();
    }
}