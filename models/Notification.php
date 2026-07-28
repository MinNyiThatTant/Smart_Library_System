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

    public function getAll($userId = null, $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];

        if ($userId) {
            $sql .= " AND (user_id = ? OR user_id IS NULL)";
            $params[] = $userId;
        }

        $sql .= " ORDER BY created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCount($userId = null, $unreadOnly = false) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        $params = [];

        if ($userId) {
            $sql .= " AND (user_id = ? OR user_id IS NULL)";
            $params[] = $userId;
        }

        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (user_id, member_id, title, message, type, priority, link) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['user_id'] ?? null,
            $data['member_id'] ?? null,
            $data['title'],
            $data['message'],
            $data['type'] ?? 'info',
            $data['priority'] ?? 'medium',
            $data['link'] ?? null
        ]);
    }

    public function markAsRead($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_read = 1, read_at = NOW() WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function markAllAsRead($userId) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_read = 1, read_at = NOW() WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0");
        return $stmt->execute([$userId]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteOld($days = 30) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY) AND is_read = 1");
        return $stmt->execute([$days]);
    }

    public function getUnreadCount($userId) {
        return $this->getCount($userId, true);
    }

    public function getRecent($userId, $limit = 10) {
        return $this->getAll($userId, $limit, 0);
    }

    public function sendOverdueReminders() {
        $borrowModel = new Borrow();
        $overdueList = $borrowModel->getOverdueList();
        
        $sent = 0;
        foreach ($overdueList as $borrow) {
            $this->create([
                'user_id' => null,
                'member_id' => $borrow['member_id'],
                'title' => 'Book Overdue Reminder',
                'message' => "The book '{$borrow['book_title']}' is overdue by {$borrow['days_overdue']} days. Please return it immediately.",
                'type' => 'warning',
                'priority' => 'high',
                'link' => '/borrow/index.php'
            ]);
            $sent++;
        }
        return $sent;
    }

    public function sendDueSoonReminders($days = 3) {
        $borrowModel = new Borrow();
        $dueSoonList = $borrowModel->getDueSoon($days);
        
        $sent = 0;
        foreach ($dueSoonList as $borrow) {
            $this->create([
                'user_id' => null,
                'member_id' => $borrow['member_id'],
                'title' => 'Book Due Soon',
                'message' => "The book '{$borrow['book_title']}' is due in {$borrow['days_until_due']} days. Please return it on time.",
                'type' => 'info',
                'priority' => 'medium',
                'link' => '/borrow/index.php'
            ]);
            $sent++;
        }
        return $sent;
    }

    public function sendFineAlert($fineId) {
        $fineModel = new Fine();
        $fine = $fineModel->getById($fineId);
        
        if ($fine) {
            return $this->create([
                'user_id' => null,
                'member_id' => $fine['member_id'],
                'title' => 'Fine Alert',
                'message' => "You have a fine of {$fine['amount']} for overdue book. Please pay it as soon as possible.",
                'type' => 'error',
                'priority' => 'high',
                'link' => '/fines/index.php'
            ]);
        }
        return false;
    }
}