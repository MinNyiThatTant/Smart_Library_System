<?php
/**
 * Fine Model
 */

class Fine {
    private $db;
    private $table = 'fines';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT f.*, 
                       u.full_name as member_name, u.email,
                       m.membership_number,
                       b.borrow_number,
                       bk.title as book_title
                FROM {$this->table} f
                INNER JOIN members m ON f.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                LEFT JOIN borrowings b ON f.borrowing_id = b.id
                LEFT JOIN books bk ON b.book_id = bk.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND f.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['member_id'])) {
            $sql .= " AND f.member_id = ?";
            $params[] = $filters['member_id'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND f.created_at >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND f.created_at <= ?";
            $params[] = $filters['date_to'];
        }

        $sql .= " ORDER BY f.created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['member_id'])) {
            $sql .= " AND member_id = ?";
            $params[] = $filters['member_id'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT f.*, 
                   u.full_name as member_name, u.email,
                   m.membership_number,
                   (SELECT full_name FROM users WHERE id = f.paid_by) as paid_by_name
            FROM {$this->table} f
            INNER JOIN members m ON f.member_id = m.id
            INNER JOIN users u ON m.user_id = u.id
            WHERE f.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (member_id, borrowing_id, amount, reason, status, notes) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $data['member_id'],
            $data['borrowing_id'] ?? null,
            $data['amount'],
            $data['reason'] ?? null,
            $data['status'] ?? 'pending',
            $data['notes'] ?? null
        ]);

        if ($result) {
            // Update member outstanding fines
            $memberModel = new Member();
            $memberModel->updateFines($data['member_id'], $data['amount'], 'add');
        }

        return $result;
    }

    public function update($id, $data) {
        $fields = [];
        $params = [];

        $allowedFields = ['amount', 'reason', 'status', 'notes'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        $params[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function pay($id, $paidBy) {
        $fine = $this->getById($id);
        if (!$fine) {
            throw new Exception('Fine not found');
        }

        if ($fine['status'] === 'paid') {
            throw new Exception('Fine already paid');
        }

        $this->db->beginTransaction();
        try {
            $sql = "UPDATE {$this->table} SET 
                    status = 'paid', 
                    paid_date = CURDATE(), 
                    paid_by = ?
                    WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$paidBy, $id]);

            if (!$result) {
                throw new Exception('Failed to update fine');
            }

            // Update member outstanding fines
            $memberModel = new Member();
            $memberModel->updateFines($fine['member_id'], $fine['amount'], 'subtract');

            $this->db->commit();

            // Log activity
            log_activity($paidBy, 'pay_fine', "Paid fine amount: {$fine['amount']}");

            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function waive($id, $waivedBy) {
        $fine = $this->getById($id);
        if (!$fine) {
            throw new Exception('Fine not found');
        }

        if ($fine['status'] === 'paid') {
            throw new Exception('Fine already paid');
        }

        $this->db->beginTransaction();
        try {
            $sql = "UPDATE {$this->table} SET 
                    status = 'waived', 
                    paid_date = CURDATE(), 
                    paid_by = ?
                    WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$waivedBy, $id]);

            if (!$result) {
                throw new Exception('Failed to waive fine');
            }

            // Update member outstanding fines
            $memberModel = new Member();
            $memberModel->updateFines($fine['member_id'], $fine['amount'], 'subtract');

            $this->db->commit();

            // Log activity
            log_activity($waivedBy, 'waive_fine', "Waived fine amount: {$fine['amount']}");

            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getTotalOutstanding() {
        $stmt = $this->db->prepare("SELECT SUM(amount) as total FROM {$this->table} WHERE status = 'pending'");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    public function getTotalCollected() {
        $stmt = $this->db->prepare("SELECT SUM(amount) as total FROM {$this->table} WHERE status = 'paid'");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    public function getMemberOutstandingFines($memberId) {
        $stmt = $this->db->prepare("
            SELECT SUM(amount) as total 
            FROM {$this->table} 
            WHERE member_id = ? AND status = 'pending'
        ");
        $stmt->execute([$memberId]);
        return $stmt->fetch()['total'] ?? 0;
    }

    public function getStatistics() {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_fines,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_amount,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid_amount,
                SUM(CASE WHEN status = 'waived' THEN amount ELSE 0 END) as waived_amount,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_count,
                COUNT(CASE WHEN status = 'waived' THEN 1 END) as waived_count
            FROM {$this->table}
        ");
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getMonthlyStats($year = null) {
        if (!$year) $year = date('Y');
        
        $stmt = $this->db->prepare("
            SELECT 
                MONTH(created_at) as month,
                COUNT(*) as total_fines,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_amount,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid_amount,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_count
            FROM {$this->table}
            WHERE YEAR(created_at) = ?
            GROUP BY MONTH(created_at)
            ORDER BY month ASC
        ");
        $stmt->execute([$year]);
        return $stmt->fetchAll();
    }

    public function delete($id) {
        $fine = $this->getById($id);
        if (!$fine) return false;

        if ($fine['status'] !== 'pending') {
            return false; // Only pending fines can be deleted
        }

        $this->db->beginTransaction();
        try {
            // Update member outstanding fines
            $memberModel = new Member();
            $memberModel->updateFines($fine['member_id'], $fine['amount'], 'subtract');

            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}