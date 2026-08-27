<?php
/**
 * Borrow Model
 */

class Borrow {
    private $db;
    private $table = 'borrowings';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all borrowings with filters
     */
    public function getAll($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT b.*, 
                       u.full_name as member_name, u.email as member_email, u.phone,
                       m.membership_number,
                       bk.title as book_title, bk.isbn, bk.barcode as book_barcode,
                       bc.copy_number, bc.barcode as copy_barcode,
                       (SELECT full_name FROM users WHERE id = b.issued_by) as issued_by_name,
                       (SELECT full_name FROM users WHERE id = b.returned_by) as returned_by_name,
                       DATEDIFF(CURDATE(), b.due_date) as days_overdue,
                       CASE 
                           WHEN b.due_date < CURDATE() AND b.status IN ('borrowed', 'overdue') THEN 1 
                           ELSE 0 
                       END as is_overdue
                FROM {$this->table} b
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN books bk ON b.book_id = bk.id
                INNER JOIN book_copies bc ON b.book_copy_id = bc.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND b.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['member_id'])) {
            $sql .= " AND b.member_id = ?";
            $params[] = $filters['member_id'];
        }

        if (!empty($filters['book_id'])) {
            $sql .= " AND b.book_id = ?";
            $params[] = $filters['book_id'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND b.borrow_date >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND b.borrow_date <= ?";
            $params[] = $filters['date_to'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $sql .= " AND (u.full_name LIKE ? OR bk.title LIKE ? OR b.borrow_number LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY b.created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)$offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get borrowings count with filters
     */
    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} b
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN books bk ON b.book_id = bk.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND b.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['member_id'])) {
            $sql .= " AND b.member_id = ?";
            $params[] = $filters['member_id'];
        }

        if (!empty($filters['book_id'])) {
            $sql .= " AND b.book_id = ?";
            $params[] = $filters['book_id'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $sql .= " AND (u.full_name LIKE ? OR bk.title LIKE ?)";
            $params[] = $search;
            $params[] = $search;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get borrowing by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT b.*, 
                   u.full_name as member_name, u.email as member_email, u.phone,
                   m.membership_number,
                   bk.title as book_title, bk.isbn, bk.barcode as book_barcode,
                   bc.copy_number, bc.barcode as copy_barcode,
                   (SELECT full_name FROM users WHERE id = b.issued_by) as issued_by_name,
                   (SELECT full_name FROM users WHERE id = b.returned_by) as returned_by_name,
                   DATEDIFF(CURDATE(), b.due_date) as days_overdue,
                   CASE 
                       WHEN b.due_date < CURDATE() AND b.status IN ('borrowed', 'overdue') THEN 1 
                       ELSE 0 
                   END as is_overdue
            FROM {$this->table} b
            INNER JOIN members m ON b.member_id = m.id
            INNER JOIN users u ON m.user_id = u.id
            INNER JOIN books bk ON b.book_id = bk.id
            INNER JOIN book_copies bc ON b.book_copy_id = bc.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get borrowing by borrow number
     */
    public function getByBorrowNumber($borrowNumber) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE borrow_number = ?");
        $stmt->execute([$borrowNumber]);
        return $stmt->fetch();
    }

    /**
     * Create new borrowing
     */
    public function create($data) {
        $this->db->beginTransaction();
        try {
            // Generate borrow number
            $borrowNumber = 'BRW' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            // Create borrowing record
            $sql = "INSERT INTO {$this->table} 
                    (borrow_number, member_id, book_id, book_copy_id, borrow_date, 
                     due_date, status, issued_by, notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $borrowNumber,
                $data['member_id'],
                $data['book_id'],
                $data['book_copy_id'],
                $data['borrow_date'] ?? date('Y-m-d'),
                $data['due_date'],
                'borrowed',
                $data['issued_by'],
                $data['notes'] ?? null
            ]);

            if (!$result) {
                throw new Exception('Failed to create borrowing record');
            }

            $borrowId = $this->db->lastInsertId();

            // Update book copy status
            $stmt = $this->db->prepare("UPDATE book_copies SET status = 'borrowed' WHERE id = ?");
            $stmt->execute([$data['book_copy_id']]);

            // Update book available copies
            $stmt = $this->db->prepare("
                UPDATE books SET 
                available_copies = available_copies - 1, 
                borrowed_copies = borrowed_copies + 1 
                WHERE id = ?
            ");
            $stmt->execute([$data['book_id']]);

            // Update book status if no available copies
            $stmt = $this->db->prepare("
                UPDATE books SET status = 'borrowed' 
                WHERE id = ? AND available_copies = 0
            ");
            $stmt->execute([$data['book_id']]);

            // Update member borrow count
            $memberModel = new Member();
            $memberModel->updateBorrowCount($data['member_id'], true);

            $this->db->commit();

            // Log activity
            log_activity($data['issued_by'], 'issue_book', "Issued book to member ID: {$data['member_id']}");

            return $borrowId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Return book
     */
    public function returnBook($id, $returnData) {
        $borrowing = $this->getById($id);
        if (!$borrowing) {
            throw new Exception('Borrowing record not found');
        }

        if ($borrowing['status'] === 'returned') {
            throw new Exception('Book already returned');
        }

        $this->db->beginTransaction();
        try {
            $actualReturnDate = $returnData['return_date'] ?? date('Y-m-d');
            $status = 'returned';
            
            // Calculate fine if overdue
            $fineAmount = 0;
            if (strtotime($actualReturnDate) > strtotime($borrowing['due_date'])) {
                $daysOverdue = daysBetween($borrowing['due_date'], $actualReturnDate);
                $finePerDay = $this->getFinePerDay();
                $fineAmount = $daysOverdue * $finePerDay;
                
                $gracePeriod = $this->getGracePeriod();
                if ($daysOverdue <= $gracePeriod) {
                    $fineAmount = 0;
                }
            }

            // Update borrowing record
            $sql = "UPDATE {$this->table} SET 
                    return_date = ?,
                    actual_return_date = ?,
                    status = ?,
                    fine_amount = ?,
                    returned_by = ?
                    WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $actualReturnDate,
                $actualReturnDate,
                $status,
                $fineAmount,
                $returnData['returned_by'],
                $id
            ]);

            if (!$result) {
                throw new Exception('Failed to update borrowing record');
            }

            // Update book copy status
            $stmt = $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE id = ?");
            $stmt->execute([$borrowing['book_copy_id']]);

            // Update book available copies
            $stmt = $this->db->prepare("
                UPDATE books SET 
                available_copies = available_copies + 1, 
                borrowed_copies = borrowed_copies - 1,
                status = CASE 
                    WHEN (available_copies + 1) > 0 THEN 'available' 
                    ELSE 'borrowed' 
                END
                WHERE id = ?
            ");
            $stmt->execute([$borrowing['book_id']]);

            // Update book borrow count
            $stmt = $this->db->prepare("UPDATE books SET borrow_count = borrow_count + 1 WHERE id = ?");
            $stmt->execute([$borrowing['book_id']]);

            // Update member borrow count
            $memberModel = new Member();
            $memberModel->updateBorrowCount($borrowing['member_id'], false);

            // Add fine if applicable
            if ($fineAmount > 0) {
                $fineModel = new Fine();
                $fineData = [
                    'member_id' => $borrowing['member_id'],
                    'borrowing_id' => $id,
                    'amount' => $fineAmount,
                    'reason' => 'Late return',
                    'status' => 'pending'
                ];
                $fineModel->create($fineData);
            }

            $this->db->commit();

            // Log activity
            log_activity($returnData['returned_by'], 'return_book', "Returned book ID: {$borrowing['book_id']}");

            return [
                'fine_amount' => $fineAmount,
                'days_overdue' => $fineAmount > 0 ? daysBetween($borrowing['due_date'], $actualReturnDate) : 0
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Renew book
     */
    public function renew($id, $renewData) {
        $borrowing = $this->getById($id);
        if (!$borrowing) {
            throw new Exception('Borrowing record not found');
        }

        if ($borrowing['status'] === 'returned') {
            throw new Exception('Book already returned');
        }

        $maxRenewals = $this->getMaxRenewals();
        if ($borrowing['renewal_count'] >= $maxRenewals) {
            throw new Exception('Maximum renewals reached (' . $maxRenewals . ')');
        }

        $this->db->beginTransaction();
        try {
            $borrowDays = $this->getBorrowDays();
            $newDueDate = date('Y-m-d', strtotime($borrowing['due_date'] . ' + ' . $borrowDays . ' days'));

            $sql = "UPDATE {$this->table} SET 
                    due_date = ?,
                    renewal_count = renewal_count + 1,
                    status = 'renewed'
                    WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$newDueDate, $id]);

            if (!$result) {
                throw new Exception('Failed to renew borrowing');
            }

            $this->db->commit();

            // Log activity
            log_activity($renewData['renewed_by'] ?? get_user_id(), 'renew_book', "Renewed book ID: {$borrowing['book_id']}");

            return ['new_due_date' => $newDueDate];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get active borrowings count
     */
    public function getActiveBorrowings() {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM {$this->table} 
            WHERE status IN ('borrowed', 'overdue')
        ");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get overdue borrowings count
     */
    public function getOverdueBorrowings() {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM {$this->table} 
            WHERE due_date < CURDATE() AND status IN ('borrowed', 'overdue')
        ");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get overdue list
     */
    public function getOverdueList($limit = null) {
        $sql = "SELECT b.*, 
                       u.full_name as member_name, u.email, u.phone,
                       bk.title as book_title,
                       DATEDIFF(CURDATE(), b.due_date) as days_overdue
                FROM {$this->table} b
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN books bk ON b.book_id = bk.id
                WHERE b.due_date < CURDATE() AND b.status IN ('borrowed', 'overdue')
                ORDER BY b.due_date ASC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$limit]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    }

    /**
     * Get due soon list
     */
    public function getDueSoon($days = 3) {
        $stmt = $this->db->prepare("
            SELECT b.*, 
                   u.full_name as member_name, u.email,
                   bk.title as book_title,
                   DATEDIFF(b.due_date, CURDATE()) as days_until_due
            FROM {$this->table} b
            INNER JOIN members m ON b.member_id = m.id
            INNER JOIN users u ON m.user_id = u.id
            INNER JOIN books bk ON b.book_id = bk.id
            WHERE b.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            AND b.status IN ('borrowed', 'overdue')
            ORDER BY b.due_date ASC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }

    /**
     * Get borrowing statistics
     */
    public function getStatistics($period = 'monthly') {
        $sql = "SELECT 
                    COUNT(*) as total_borrowings,
                    SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as total_returns,
                    SUM(CASE WHEN status IN ('borrowed', 'overdue') THEN 1 ELSE 0 END) as active_borrowings,
                    SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
                    AVG(CASE WHEN status = 'returned' THEN DATEDIFF(return_date, borrow_date) ELSE NULL END) as avg_borrow_days,
                    SUM(CASE WHEN status = 'returned' AND return_date > due_date THEN 1 ELSE 0 END) as late_returns,
                    SUM(fine_amount) as total_fines
                FROM {$this->table}";

        if ($period === 'monthly') {
            $sql .= " WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
        } elseif ($period === 'weekly') {
            $sql .= " WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
        } elseif ($period === 'yearly') {
            $sql .= " WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Get daily borrowing stats
     */
    public function getDailyStats($days = 30) {
        $stmt = $this->db->prepare("
            SELECT 
                DATE(borrow_date) as date,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returns
            FROM {$this->table}
            WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(borrow_date)
            ORDER BY date DESC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }

    /**
     * Get member borrowing history
     */
    /**
 * Get member borrowing history
 */
public function getMemberBorrowings($memberId, $limit = null) {
    $sql = "SELECT b.*, bk.title as book_title, bk.isbn, bk.barcode as book_barcode,
                   bc.copy_number, bc.barcode as copy_barcode,
                   DATEDIFF(CURDATE(), b.due_date) as days_overdue,
                   CASE 
                       WHEN b.due_date < CURDATE() AND b.status IN ('borrowed', 'overdue') THEN 1 
                       ELSE 0 
                   END as is_overdue
            FROM {$this->table} b
            INNER JOIN books bk ON b.book_id = bk.id
            INNER JOIN book_copies bc ON b.book_copy_id = bc.id
            WHERE b.member_id = ?
            ORDER BY b.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$memberId, $limit]);
    } else {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$memberId]);
    }
    
    return $stmt->fetchAll();
}

    /**
     * Get book borrowing history
     */
    public function getBookBorrowings($bookId, $limit = null) {
        $sql = "SELECT b.*, u.full_name as member_name, m.membership_number
                FROM {$this->table} b
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE b.book_id = ?
                ORDER BY b.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$bookId, $limit]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$bookId]);
        }
        
        return $stmt->fetchAll();
    }

    /**
     * Get settings values
     */
    private function getFinePerDay() {
        try {
            $settings = new Setting();
            return floatval($settings->get('fine_per_day', '1.00'));
        } catch (Exception $e) {
            return 1.00;
        }
    }

    private function getGracePeriod() {
        try {
            $settings = new Setting();
            return intval($settings->get('grace_period_days', '3'));
        } catch (Exception $e) {
            return 3;
        }
    }

    private function getBorrowDays() {
        try {
            $settings = new Setting();
            return intval($settings->get('max_borrow_days', '14'));
        } catch (Exception $e) {
            return 14;
        }
    }

    private function getMaxRenewals() {
        try {
            $settings = new Setting();
            return intval($settings->get('max_renewal_count', '2'));
        } catch (Exception $e) {
            return 2;
        }
    }
}