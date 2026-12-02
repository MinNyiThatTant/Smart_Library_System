<?php

/**
 * Borrow Model
 */

require_once __DIR__ . '/Setting.php';


class Borrow
{
    private $db;
    private $table = 'borrowings';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all borrowings with filters
     */
    public function getAll($limit = null, $offset = null, $filters = [])
    {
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
            if ($filters['status'] === 'overdue') {
                $sql .= " AND (
                    b.status = 'overdue' 
                    OR (
                        b.status = 'borrowed' 
                        AND b.due_date < CURDATE() 
                        AND b.actual_return_date IS NULL
                    )
                )";
            } elseif ($filters['status'] === 'borrowed') {
                // Include renewed as well
                $sql .= " AND b.status IN ('borrowed', 'renewed')";
            } elseif ($filters['status'] === 'returned') {
                $sql .= " AND b.status IN ('returned', 'lost', 'damaged')";
            } else {
                $sql .= " AND b.status = ?";
                $params[] = $filters['status'];
            }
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
     * Get ALL active borrowings for return page
     * (overdue, borrowed, renewed)
     */
    public function getActiveBorrowingsList()
    {
        $sql = "SELECT b.*, 
                   u.full_name as member_name, u.email,
                   m.membership_number,
                   bk.title as book_title, bk.isbn,
                   bc.copy_number, bc.barcode as copy_barcode,
                   DATEDIFF(CURDATE(), b.due_date) as days_overdue
            FROM {$this->table} b
            INNER JOIN members m ON b.member_id = m.id
            INNER JOIN users u ON m.user_id = u.id
            INNER JOIN books bk ON b.book_id = bk.id
            INNER JOIN book_copies bc ON b.book_copy_id = bc.id
            WHERE b.status IN ('borrowed', 'renewed', 'overdue')
              AND b.actual_return_date IS NULL
            ORDER BY b.due_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }


    /**
     * Get borrowings count with filters
     */
    public function getCount($filters = [])
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} b
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN books bk ON b.book_id = bk.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'overdue') {
                $sql .= " AND (
                    b.status = 'overdue' 
                    OR (
                        b.status = 'borrowed' 
                        AND b.due_date < CURDATE() 
                        AND b.actual_return_date IS NULL
                    )
                )";
            } elseif ($filters['status'] === 'borrowed') {
                $sql .= " AND b.status IN ('borrowed', 'renewed', 'overdue')";
            } elseif ($filters['status'] === 'returned') {
                $sql .= " AND b.status IN ('returned', 'lost', 'damaged')";
            } else {
                $sql .= " AND b.status = ?";
                $params[] = $filters['status'];
            }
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
    public function getById($id)
    {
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
    public function getByBorrowNumber($borrowNumber)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE borrow_number = ?");
        $stmt->execute([$borrowNumber]);
        return $stmt->fetch();
    }

    /**
     * Create new borrowing
     */
    public function create($data)
    {
        $this->db->beginTransaction();
        try {
            $borrowNumber = generateBorrowNumber();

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

            $stmt = $this->db->prepare("UPDATE book_copies SET status = 'borrowed' WHERE id = ?");
            $stmt->execute([$data['book_copy_id']]);

            $this->recalculateBookCounts($data['book_id']);

            $memberModel = new Member();
            $memberModel->updateBorrowCount($data['member_id'], true);

            $this->db->commit();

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
    public function returnBook($id, $returnData)
    {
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
            $condition = $returnData['condition'] ?? 'good';

            $newCopyStatus = 'available';
            if ($condition === 'damaged') {
                $newCopyStatus = 'damaged';
            } elseif ($condition === 'lost') {
                $newCopyStatus = 'lost';
            } elseif ($condition === 'poor') {
                $newCopyStatus = 'available';
            }

            $borrowStatus = 'returned';
            if ($newCopyStatus === 'lost') {
                $borrowStatus = 'lost';
            } elseif ($newCopyStatus === 'damaged') {
                $borrowStatus = 'damaged';
            }

            $fineAmount = 0;
            if (strtotime($actualReturnDate) > strtotime($borrowing['due_date'])) {
                $daysOverdue = daysBetween($borrowing['due_date'], $actualReturnDate);
                $gracePeriod = $this->getGracePeriod();

                if ($daysOverdue > $gracePeriod) {
                    $chargeableDays = $daysOverdue - $gracePeriod;
                    $fineAmount = $chargeableDays * $this->getFinePerDay();

                    // Max fine
                    $maxFine = $this->getMaxFineAmount();
                    if ($fineAmount > $maxFine) {
                        $fineAmount = $maxFine;
                    }
                }
            }



            $sql = "UPDATE {$this->table} SET 
                    return_date = ?,
                    actual_return_date = ?,
                    status = ?,
                    fine_amount = ?,
                    returned_by = ?,
                    notes = COALESCE(?, notes)
                    WHERE id = ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $actualReturnDate,
                $actualReturnDate,
                $borrowStatus,
                $fineAmount,
                $returnData['returned_by'],
                $returnData['notes'] ?? null,
                $id
            ]);

            $stmt = $this->db->prepare("
                UPDATE book_copies 
                SET status = ?, 
                    condition_rating = CASE 
                        WHEN ? = 'poor' THEN 2 
                        WHEN ? = 'damaged' THEN 1 
                        ELSE condition_rating 
                    END 
                WHERE id = ?
            ");
            $stmt->execute([$newCopyStatus, $condition, $condition, $borrowing['book_copy_id']]);

            $this->recalculateBookCounts($borrowing['book_id']);

            $stmt = $this->db->prepare("UPDATE books SET borrow_count = borrow_count + 1 WHERE id = ?");
            $stmt->execute([$borrowing['book_id']]);

            // Member borrow count 
            $memberModel = new Member();
            $member = $memberModel->getById($borrowing['member_id']);

            if ($member && $member['current_borrowed'] > 0) {
                $memberModel->updateBorrowCount($borrowing['member_id'], false);
            } else {
                // current_borrowed = 0 
                error_log("⚠️ Member {$borrowing['member_id']} current_borrowed already 0");
            }

            if ($fineAmount > 0) {
                $fineModel = new Fine();
                $fineModel->create([
                    'member_id' => $borrowing['member_id'],
                    'borrowing_id' => $id,
                    'amount' => $fineAmount,
                    'reason' => 'Late return',
                    'status' => 'pending'
                ]);

                $stmt = $this->db->prepare("
                    UPDATE members 
                    SET outstanding_fines = outstanding_fines + ?, 
                        total_fines = total_fines + ? 
                    WHERE id = ?
                ");
                $stmt->execute([$fineAmount, $fineAmount, $borrowing['member_id']]);
            }

            $this->db->commit();

            log_activity(
                $returnData['returned_by'],
                'return_book',
                "Returned book ID: {$borrowing['book_id']} - Condition: $condition"
            );

            return [
                'fine_amount' => $fineAmount,
                'days_overdue' => $fineAmount > 0 ? daysBetween($borrowing['due_date'], $actualReturnDate) : 0,
                'condition' => $condition,
                'copy_status' => $newCopyStatus
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getMaxFineAmount()
    {
        try {
            $settings = new Setting();
            return floatval($settings->get('max_fine_amount', '50000'));
        } catch (Exception $e) {
            return 50000;  // Default 50,000 MMK
        }
    }

    /**
     * Recalculate book counts from book_copies
     */
    public function recalculateBookCounts($bookId)
    {
        $sql = "UPDATE books SET 
                    total_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = ?),
                    available_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'available'),
                    borrowed_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'borrowed'),
                    reserved_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'reserved'),
                    damaged_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status IN ('damaged', 'in_repair')),
                    lost_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'lost')
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$bookId, $bookId, $bookId, $bookId, $bookId, $bookId, $bookId]);

        $stmt = $this->db->prepare("
            UPDATE books SET status = CASE
                WHEN available_copies > 0 THEN 'available'
                WHEN borrowed_copies > 0 THEN 'borrowed'
                WHEN damaged_copies > 0 THEN 'maintenance'
                WHEN lost_copies > 0 AND available_copies = 0 AND borrowed_copies = 0 THEN 'lost'
                ELSE 'available'
            END
            WHERE id = ?
        ");
        $stmt->execute([$bookId]);
    }

    /**
     * Renew book
     */
    public function renew($id, $renewData = [])
    {
        $borrowing = $this->getById($id);
        if (!$borrowing) {
            throw new Exception('Borrowing record not found');
        }

        if ($borrowing['status'] === 'returned') {
            throw new Exception('Book already returned');
        }

        if ($borrowing['status'] === 'overdue') {
            throw new Exception('Cannot renew overdue book. Please return it first.');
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
        status = CASE 
            WHEN status = 'borrowed' THEN 'renewed' 
            ELSE status 
        END
        WHERE id = ?";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$newDueDate, $id]);

            if (!$result) {
                throw new Exception('Failed to renew borrowing');
            }

            $this->db->commit();

            log_activity(
                $renewData['renewed_by'] ?? get_user_id(),
                'renew_book',
                "Renewed book ID: {$borrowing['book_id']} - New due: $newDueDate"
            );

            return [
                'new_due_date' => $newDueDate,
                'renewal_count' => $borrowing['renewal_count'] + 1
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get active borrowings count
     */
    public function getActiveBorrowings()
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM {$this->table} 
            WHERE status IN ('borrowed', 'overdue')
        ");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get overdue borrowings count (dynamic)
     */
    public function getOverdueBorrowings()
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM {$this->table} 
            WHERE due_date < CURDATE() 
              AND status IN ('borrowed', 'overdue')
              AND actual_return_date IS NULL
        ");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get overdue list
     */
    public function getOverdueList($limit = null)
    {
        $sql = "SELECT b.*, 
                       u.full_name as member_name, u.email, u.phone,
                       bk.title as book_title,
                       DATEDIFF(CURDATE(), b.due_date) as days_overdue
                FROM {$this->table} b
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN books bk ON b.book_id = bk.id
                WHERE b.due_date < CURDATE() 
                  AND b.status IN ('borrowed', 'overdue')
                  AND b.actual_return_date IS NULL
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
    public function getDueSoon($days = 3)
    {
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
     * Get borrowing statistics — Dynamic Overdue
     */
    public function getStatistics($period = 'monthly')
    {
        $sql = "SELECT 
                    COUNT(*) as total_borrowings,
                    SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as total_returns,
                    SUM(CASE 
                        WHEN status IN ('borrowed', 'overdue') 
                        AND actual_return_date IS NULL 
                        THEN 1 ELSE 0 
                    END) as active_borrowings,
                    SUM(CASE 
                        WHEN due_date < CURDATE() 
                        AND status IN ('borrowed', 'overdue') 
                        AND actual_return_date IS NULL 
                        THEN 1 ELSE 0 
                    END) as overdue_count,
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
    public function getDailyStats($days = 30)
    {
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
    public function getMemberBorrowings($memberId, $limit = null)
    {
        $sql = "SELECT b.*, bk.title as book_title, bk.isbn, bk.barcode as book_barcode,
                       bc.copy_number, bc.barcode as copy_barcode,
                       DATEDIFF(CURDATE(), b.due_date) as days_overdue,
                       CASE 
                           WHEN b.due_date < CURDATE() 
                           AND b.status IN ('borrowed', 'overdue') 
                           AND b.actual_return_date IS NULL 
                           THEN 1 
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
    public function getBookBorrowings($bookId, $limit = null)
    {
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

    // ============================================
    // Settings
    // ============================================

    public function getFinePerDay()
    {
        try {
            $settings = new Setting();
            return floatval($settings->get('fine_per_day', '1000'));
        } catch (Exception $e) {
            return 1000;
        }
    }

    public function getGracePeriod()
    {
        try {
            $settings = new Setting();
            return intval($settings->get('grace_period_days', '3'));
        } catch (Exception $e) {
            return 3;
        }
    }

    public function getBorrowDays()
    {
        try {
            if (class_exists('Setting')) {
                $settings = new Setting();
                return intval($settings->get('max_borrow_days', '7'));
            }
            return 7; // Default value if Setting class doesn't exist
        } catch (Exception $e) {
            return 7; // Default value on error
        }
    }

    public function getMaxRenewals()
    {
        try {
            $settings = new Setting();
            return intval($settings->get('max_renewal_count', '2'));
        } catch (Exception $e) {
            return 2;
        }
    }

        /**
     * DataTable Server-side: Get borrowings
     * Search box + Renewed filter
     */
    public function getForDataTable($params = [])
    {
        $start  = isset($params['start']) ? (int)$params['start'] : 0;
        $length = isset($params['length']) ? (int)$params['length'] : 25;

        // ✅ Settings ကို PHP ကနေ ယူမယ်
        $finePerDay = (float)$this->getFinePerDay();
        $gracePeriod = (int)$this->getGracePeriod();
        $maxFine = (float)$this->getMaxFineAmount();

        $orderColumn = $params['order'][0]['column'] ?? 4;
        $orderDir = strtoupper($params['order'][0]['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

        $columns = [
            0 => 'b.id',
            1 => 'b.borrow_number',
            2 => 'u.full_name',
            3 => 'bk.title',
            4 => 'b.borrow_date',
            5 => 'b.due_date',
            6 => 'b.return_date',
            7 => 'b.status',
            8 => 'b.fine_amount',
        ];
        $orderBy = $columns[$orderColumn] ?? 'b.id';

        // DataTable search box + Filter form search
        $dtSearch     = $params['search']['value'] ?? '';       // DataTable built-in
        $filterSearch = $params['filters']['search'] ?? '';     // Filter form

        // DataTable search use filter form search 
        $search = !empty($dtSearch) ? $dtSearch : $filterSearch;

        // recordsTotal — borrowings table total
        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM {$this->table}");
        $stmtCount->execute();
        $recordsTotal = (int)$stmtCount->fetchColumn();

        // Base FROM + JOIN
        $baseFrom = "FROM {$this->table} b
                     INNER JOIN members m ON b.member_id = m.id
                     INNER JOIN users u ON m.user_id = u.id
                     INNER JOIN books bk ON b.book_id = bk.id
                     INNER JOIN book_copies bc ON b.book_copy_id = bc.id
                     WHERE 1=1";

        // WHERE conditions
        $whereSql = "";
        $whereParams = [];

        // Search — DataTable (or) Filter form
        if (!empty($search)) {
            $s = '%' . $search . '%';
            $whereSql .= " AND (u.full_name LIKE ? OR bk.title LIKE ? 
                                OR b.borrow_number LIKE ? OR m.membership_number LIKE ?)";
            $whereParams = array_merge($whereParams, [$s, $s, $s, $s]);
        }

        // Status filter — renewed 
        if (!empty($params['filters']['status'])) {
            $status = $params['filters']['status'];
            if ($status === 'overdue') {
                $whereSql .= " AND (b.status = 'overdue' OR (b.status IN ('borrowed', 'renewed') 
                               AND b.due_date < CURDATE() AND b.actual_return_date IS NULL))";
            } elseif ($status === 'borrowed') {
                $whereSql .= " AND b.status = 'borrowed' AND b.due_date >= CURDATE()";
            } elseif ($status === 'returned') {
                $whereSql .= " AND b.status IN ('returned', 'lost', 'damaged')";
            } elseif ($status === 'renewed') {
                // Renewed — renewal_count > 0
                $whereSql .= " AND b.renewal_count > 0";
            } else {
                $whereSql .= " AND b.status = ?";
                $whereParams[] = $status;
            }
        }
        if (!empty($params['filters']['member_id'])) {
            $whereSql .= " AND b.member_id = ?";
            $whereParams[] = $params['filters']['member_id'];
        }
        if (!empty($params['filters']['date_from'])) {
            $whereSql .= " AND b.borrow_date >= ?";
            $whereParams[] = $params['filters']['date_from'];
        }
        if (!empty($params['filters']['date_to'])) {
            $whereSql .= " AND b.borrow_date <= ?";
            $whereParams[] = $params['filters']['date_to'];
        }

        // recordsFiltered — only count query
        $countSql = "SELECT COUNT(*) FROM {$this->table} b WHERE 1=1";
        $countParams = [];

        if (!empty($search)) {
            $s = '%' . $search . '%';
            $countSql .= " AND (b.borrow_number LIKE ? OR b.id IN (
                SELECT b2.id FROM {$this->table} b2
                INNER JOIN members m2 ON b2.member_id = m2.id
                INNER JOIN users u2 ON m2.user_id = u2.id
                INNER JOIN books bk2 ON b2.book_id = bk2.id
                WHERE u2.full_name LIKE ? OR bk2.title LIKE ? OR m2.membership_number LIKE ?
            ))";
            $countParams = array_merge($countParams, [$s, $s, $s, $s]);
        }

        if (!empty($params['filters']['status'])) {
            $status = $params['filters']['status'];
            if ($status === 'overdue') {
                $countSql .= " AND (b.status = 'overdue' OR (b.status IN ('borrowed', 'renewed') 
                               AND b.due_date < CURDATE() AND b.actual_return_date IS NULL))";
            } elseif ($status === 'borrowed') {
                $countSql .= " AND b.status = 'borrowed' AND b.due_date >= CURDATE()";
            } elseif ($status === 'returned') {
                $countSql .= " AND b.status IN ('returned', 'lost', 'damaged')";
            } elseif ($status === 'renewed') {
                // Renewed — renewal_count > 0
                $countSql .= " AND b.renewal_count > 0";
            } else {
                $countSql .= " AND b.status = ?";
                $countParams[] = $status;
            }
        }
        if (!empty($params['filters']['member_id'])) {
            $countSql .= " AND b.member_id = ?";
            $countParams[] = $params['filters']['member_id'];
        }
        if (!empty($params['filters']['date_from'])) {
            $countSql .= " AND b.borrow_date >= ?";
            $countParams[] = $params['filters']['date_from'];
        }
        if (!empty($params['filters']['date_to'])) {
            $countSql .= " AND b.borrow_date <= ?";
            $countParams[] = $params['filters']['date_to'];
        }

        $stmtFiltered = $this->db->prepare($countSql);
        $stmtFiltered->execute($countParams);
        $recordsFiltered = (int)$stmtFiltered->fetchColumn();

                // ✅ Data query (PHP variable တွေကို တိုက်ရိုက် ထည့်ပေးလိုက်တယ်)
        $sql = "SELECT b.*, 
                       u.full_name as member_name, u.email as member_email,
                       m.membership_number,
                       bk.title as book_title, bk.isbn,
                       bc.copy_number,
                       DATEDIFF(CURDATE(), b.due_date) as days_overdue,
                       CASE 
                           WHEN b.due_date < CURDATE() AND b.status IN ('borrowed', 'overdue', 'renewed') 
                           AND b.actual_return_date IS NULL
                           THEN 1 ELSE 0 
                       END as is_overdue,
                       CASE 
                           WHEN b.status IN ('borrowed', 'overdue', 'renewed') 
                           AND b.due_date < CURDATE() 
                           AND b.actual_return_date IS NULL 
                           THEN LEAST(
                               GREATEST(0, DATEDIFF(CURDATE(), b.due_date) - " . $gracePeriod . ") * " . $finePerDay . ", 
                               " . $maxFine . "
                           )
                           ELSE b.fine_amount
                       END as calculated_fine
                " . $baseFrom . $whereSql . "
                ORDER BY $orderBy $orderDir";

        if ($length != -1) {
            $sql .= " LIMIT ? OFFSET ?";
            $whereParams[] = $length;
            $whereParams[] = $start;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($whereParams);
        $data = $stmt->fetchAll();

        return [
            'draw' => intval($params['draw'] ?? 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ];
    }
}
