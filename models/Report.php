<?php
/**
 * Report Model — Statistics & Analytics
 */

class Report {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * ✅ Borrowing Statistics
     */
    public function getBorrowingStats($period = 'all') {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned,
                    SUM(CASE WHEN status IN ('borrowed', 'overdue') 
                        AND actual_return_date IS NULL THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN due_date < CURDATE() 
                        AND status IN ('borrowed', 'overdue') 
                        AND actual_return_date IS NULL THEN 1 ELSE 0 END) as overdue
                FROM borrowings";
        
        $params = [];
        
        if ($period === 'today') {
            $sql .= " WHERE DATE(borrow_date) = CURDATE()";
        } elseif ($period === 'week') {
            $sql .= " WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        } elseif ($period === 'month') {
            $sql .= " WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        } elseif ($period === 'year') {
            $sql .= " WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return [
            'total' => (int)($result['total'] ?? 0),
            'returned' => (int)($result['returned'] ?? 0),
            'active' => (int)($result['active'] ?? 0),
            'overdue' => (int)($result['overdue'] ?? 0)
        ];
    }

    /**
     * ✅ Fine Statistics
     */
    public function getFineStats() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected,
                SUM(CASE WHEN status = 'waived' THEN amount ELSE 0 END) as waived
            FROM fines
        ");
        $result = $stmt->fetch();
        
        return [
            'total' => (int)($result['total'] ?? 0),
            'pending' => (float)($result['pending'] ?? 0),
            'collected' => (float)($result['collected'] ?? 0),
            'waived' => (float)($result['waived'] ?? 0)
        ];
    }

    /**
     * ✅ Member Statistics
     */
    public function getMemberStats() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN is_verified = 1 THEN 1 ELSE 0 END) as verified,
                SUM(CASE WHEN membership_type = 'student' THEN 1 ELSE 0 END) as students,
                SUM(CASE WHEN membership_type = 'teacher' THEN 1 ELSE 0 END) as teachers,
                SUM(CASE WHEN membership_type = 'staff' THEN 1 ELSE 0 END) as staff
            FROM members
        ");
        $result = $stmt->fetch();
        
        return [
            'total' => (int)($result['total'] ?? 0),
            'verified' => (int)($result['verified'] ?? 0),
            'students' => (int)($result['students'] ?? 0),
            'teachers' => (int)($result['teachers'] ?? 0),
            'staff' => (int)($result['staff'] ?? 0)
        ];
    }

    /**
     * ✅ Book Statistics
     */
    public function getBookStats() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'available' AND available_copies > 0 THEN 1 ELSE 0 END) as available,
                SUM(CASE WHEN borrowed_copies > 0 THEN 1 ELSE 0 END) as borrowed,
                SUM(total_copies) as total_copies,
                SUM(available_copies) as available_copies
            FROM books
        ");
        $result = $stmt->fetch();
        
        return [
            'total' => (int)($result['total'] ?? 0),
            'available' => (int)($result['available'] ?? 0),
            'borrowed' => (int)($result['borrowed'] ?? 0),
            'total_copies' => (int)($result['total_copies'] ?? 0),
            'available_copies' => (int)($result['available_copies'] ?? 0)
        ];
    }

    /**
     * ✅ Category Distribution (Top 10)
     */
    public function getCategoryStats($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(c.name, 'Uncategorized') as name, 
                COUNT(b.id) as count 
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            GROUP BY b.category_id, c.name
            ORDER BY count DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Monthly Borrowing Trends (12 months)
     */
    public function getMonthlyStats($months = 12) {
        $stmt = $this->db->prepare("
            SELECT 
                DATE_FORMAT(borrow_date, '%Y-%m') as month,
                DATE_FORMAT(borrow_date, '%b %Y') as month_label,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returns
            FROM borrowings
            WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(borrow_date, '%Y-%m'), DATE_FORMAT(borrow_date, '%b %Y')
            ORDER BY month ASC
        ");
        $stmt->execute([$months]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Top Borrowed Books
     */
    public function getTopBooks($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT 
                b.id, b.title, b.isbn,
                a.name as author_name,
                c.name as category_name,
                COUNT(br.id) as borrow_count
            FROM books b
            LEFT JOIN authors a ON b.author_id = a.id
            LEFT JOIN categories c ON b.category_id = c.id
            LEFT JOIN borrowings br ON b.id = br.book_id
            GROUP BY b.id, b.title, b.isbn, a.name, c.name
            ORDER BY borrow_count DESC, b.title ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Top Active Members
     */
    public function getTopMembers($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT 
                m.id, m.membership_number,
                u.full_name, u.email,
                m.membership_type,
                COUNT(br.id) as borrow_count
            FROM members m
            INNER JOIN users u ON m.user_id = u.id
            LEFT JOIN borrowings br ON m.id = br.member_id
            GROUP BY m.id, m.membership_number, u.full_name, u.email, m.membership_type
            ORDER BY borrow_count DESC, u.full_name ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Overdue List
     */
    public function getOverdueList($limit = 50) {
        $stmt = $this->db->prepare("
            SELECT 
                br.id, br.borrow_number, br.borrow_date, br.due_date,
                DATEDIFF(CURDATE(), br.due_date) as days_overdue,
                u.full_name as member_name,
                u.email as member_email,
                m.membership_number,
                bk.title as book_title,
                bc.copy_number
            FROM borrowings br
            INNER JOIN members m ON br.member_id = m.id
            INNER JOIN users u ON m.user_id = u.id
            INNER JOIN books bk ON br.book_id = bk.id
            INNER JOIN book_copies bc ON br.book_copy_id = bc.id
            WHERE br.due_date < CURDATE()
              AND br.status IN ('borrowed', 'overdue')
              AND br.actual_return_date IS NULL
            ORDER BY days_overdue DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Fine Summary by Member
     */
    public function getFinesByMember($limit = 20) {
        $stmt = $this->db->prepare("
            SELECT 
                m.id, m.membership_number,
                u.full_name, u.email,
                m.outstanding_fines,
                m.total_fines
            FROM members m
            INNER JOIN users u ON m.user_id = u.id
            WHERE m.outstanding_fines > 0
            ORDER BY m.outstanding_fines DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Full Report — All Stats
     */
    public function getFullReport($period = 'all') {
        return [
            'borrowing' => $this->getBorrowingStats($period),
            'fines' => $this->getFineStats(),
            'members' => $this->getMemberStats(),
            'books' => $this->getBookStats(),
            'categories' => $this->getCategoryStats(),
            'monthly' => $this->getMonthlyStats(),
            'top_books' => $this->getTopBooks(),
            'top_members' => $this->getTopMembers(),
            'overdue' => $this->getOverdueList(),
        ];
    }

    /**
     * ✅ Dashboard Data — Recent Activities
     */
    public function getRecentActivities($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT 
                al.*, 
                u.full_name as user_name,
                u.role as user_role
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}