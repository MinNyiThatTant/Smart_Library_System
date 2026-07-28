<?php
/**
 * AI Recommendation Model
 */

class AIRecommendation {
    private $db;
    private $table = 'ai_recommendations';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getForMember($memberId, $limit = 10, $types = null) {
        $sql = "SELECT r.*, b.title, b.isbn, b.barcode, b.cover_image, b.description,
                       c.name as category_name, a.name as author_name
                FROM {$this->table} r
                INNER JOIN books b ON r.book_id = b.id
                LEFT JOIN categories c ON b.category_id = c.id
                LEFT JOIN authors a ON b.author_id = a.id
                WHERE r.member_id = ?";
        $params = [$memberId];

        if ($types) {
            $placeholders = implode(',', array_fill(0, count($types), '?'));
            $sql .= " AND r.recommendation_type IN ($placeholders)";
            $params = array_merge($params, $types);
        }

        $sql .= " ORDER BY r.score DESC LIMIT ?";
        $params[] = $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getTopRecommendations($limit = 20, $type = null) {
        $sql = "SELECT r.*, b.title, b.isbn, 
                       AVG(r.score) as avg_score,
                       COUNT(r.member_id) as recommendation_count
                FROM {$this->table} r
                INNER JOIN books b ON r.book_id = b.id
                WHERE r.generated_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $params = [];

        if ($type) {
            $sql .= " AND r.recommendation_type = ?";
            $params[] = $type;
        }

        $sql .= " GROUP BY r.book_id, b.title, b.isbn
                  ORDER BY avg_score DESC, recommendation_count DESC
                  LIMIT ?";
        $params[] = $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (member_id, book_id, score, recommendation_type, generated_date, expires_date) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['member_id'],
            $data['book_id'],
            $data['score'],
            $data['recommendation_type'],
            $data['generated_date'] ?? date('Y-m-d'),
            $data['expires_date'] ?? date('Y-m-d', strtotime('+30 days'))
        ]);
    }

    public function markClicked($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_clicked = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function markBorrowed($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_borrowed = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteOld($days = 30) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE generated_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)");
        return $stmt->execute([$days]);
    }

    public function generateCollaborativeRecommendations($memberId, $limit = 10) {
        // Find users with similar borrowing patterns
        $stmt = $this->db->prepare("
            SELECT DISTINCT b.book_id, COUNT(*) as score
            FROM borrowings b
            WHERE b.member_id IN (
                SELECT DISTINCT b2.member_id
                FROM borrowings b2
                WHERE b2.book_id IN (
                    SELECT book_id FROM borrowings WHERE member_id = ?
                )
                AND b2.member_id != ?
                GROUP BY b2.member_id
                ORDER BY COUNT(*) DESC
                LIMIT 10
            )
            AND b.book_id NOT IN (
                SELECT book_id FROM borrowings WHERE member_id = ?
            )
            GROUP BY b.book_id
            ORDER BY score DESC
            LIMIT ?
        ");
        
        $stmt->execute([$memberId, $memberId, $memberId, $limit]);
        return $stmt->fetchAll();
    }

    public function generateContentBasedRecommendations($memberId, $limit = 10) {
        // Find books similar to ones the user has borrowed
        $stmt = $this->db->prepare("
            SELECT DISTINCT b.id as book_id, 
                   (CASE WHEN b.category_id = borrowed.category_id THEN 2 ELSE 0 END +
                    CASE WHEN b.author_id = borrowed.author_id THEN 3 ELSE 0 END +
                    CASE WHEN b.publisher_id = borrowed.publisher_id THEN 1 ELSE 0 END) as score
            FROM books b
            CROSS JOIN (
                SELECT DISTINCT category_id, author_id, publisher_id
                FROM books
                WHERE id IN (SELECT book_id FROM borrowings WHERE member_id = ?)
            ) as borrowed
            WHERE b.id NOT IN (SELECT book_id FROM borrowings WHERE member_id = ?)
            AND b.status = 'available'
            HAVING score > 0
            ORDER BY score DESC
            LIMIT ?
        ");
        
        $stmt->execute([$memberId, $memberId, $limit]);
        return $stmt->fetchAll();
    }

    public function generatePopularRecommendations($memberId, $limit = 10) {
        $stmt = $this->db->prepare("
            SELECT b.id as book_id, COUNT(br.id) as score
            FROM books b
            LEFT JOIN borrowings br ON b.id = br.book_id
            WHERE b.id NOT IN (SELECT book_id FROM borrowings WHERE member_id = ?)
            AND b.status = 'available'
            GROUP BY b.id
            ORDER BY score DESC, b.views_count DESC
            LIMIT ?
        ");
        
        $stmt->execute([$memberId, $limit]);
        return $stmt->fetchAll();
    }

    public function generateRecentlyBorrowedRecommendations($memberId, $limit = 10) {
        $stmt = $this->db->prepare("
            SELECT b.id as book_id, 
                   DATEDIFF(CURDATE(), br.borrow_date) * 0.5 as score
            FROM books b
            INNER JOIN borrowings br ON b.id = br.book_id
            WHERE b.id NOT IN (SELECT book_id FROM borrowings WHERE member_id = ?)
            AND b.status = 'available'
            AND br.borrow_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY b.id
            ORDER BY score DESC
            LIMIT ?
        ");
        
        $stmt->execute([$memberId, $limit]);
        return $stmt->fetchAll();
    }

    public function generateFrequentlyTogetherRecommendations($memberId, $limit = 10) {
        // Find books frequently borrowed together
        $stmt = $this->db->prepare("
            SELECT b.id as book_id, COUNT(DISTINCT b2.member_id) as score
            FROM books b
            INNER JOIN borrowings b2 ON b.id = b2.book_id
            WHERE b.id IN (
                SELECT DISTINCT book_id
                FROM borrowings
                WHERE member_id IN (
                    SELECT DISTINCT member_id
                    FROM borrowings
                    WHERE book_id IN (SELECT book_id FROM borrowings WHERE member_id = ?)
                    AND member_id != ?
                )
            )
            AND b.id NOT IN (SELECT book_id FROM borrowings WHERE member_id = ?)
            AND b.status = 'available'
            GROUP BY b.id
            ORDER BY score DESC
            LIMIT ?
        ");
        
        $stmt->execute([$memberId, $memberId, $memberId, $limit]);
        return $stmt->fetchAll();
    }

    public function generateColdStartRecommendations($memberId, $limit = 10) {
        // For new users with no borrowing history, use department/major
        $memberModel = new Member();
        $member = $memberModel->getById($memberId);
        
        $stmt = $this->db->prepare("
            SELECT b.id as book_id, 
                   (CASE WHEN b.category_id IN (
                       SELECT c.id FROM categories c 
                       WHERE c.name IN (?, ?)
                   ) THEN 2 ELSE 1 END) as score
            FROM books b
            WHERE b.status = 'available'
            AND b.id NOT IN (SELECT book_id FROM borrowings WHERE member_id = ?)
            ORDER BY score DESC, b.views_count DESC
            LIMIT ?
        ");
        
        $department = $member['department'] ?? 'General';
        $major = $member['major'] ?? '';
        $stmt->execute([$department, $major, $memberId, $limit]);
        return $stmt->fetchAll();
    }

    public function generateAllRecommendations($memberId) {
        $recommendations = [];
        
        // Get recommendations from different algorithms
        $algorithms = [
            'collaborative' => $this->generateCollaborativeRecommendations($memberId, 5),
            'content_based' => $this->generateContentBasedRecommendations($memberId, 5),
            'popular' => $this->generatePopularRecommendations($memberId, 5),
            'recent' => $this->generateRecentlyBorrowedRecommendations($memberId, 5),
            'frequently_together' => $this->generateFrequentlyTogetherRecommendations($memberId, 5)
        ];

        // Check if user has borrowing history
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM borrowings WHERE member_id = ?");
        $stmt->execute([$memberId]);
        $hasHistory = $stmt->fetch()['count'] > 0;

        if (!$hasHistory) {
            $algorithms['cold_start'] = $this->generateColdStartRecommendations($memberId, 5);
        }

        // Process and store recommendations
        foreach ($algorithms as $type => $results) {
            foreach ($results as $result) {
                $recommendations[] = [
                    'member_id' => $memberId,
                    'book_id' => $result['book_id'],
                    'score' => isset($result['score']) ? min($result['score'] / 10, 1) : 0.5,
                    'recommendation_type' => $type
                ];
            }
        }

        // Store in database
        foreach ($recommendations as $rec) {
            $this->create($rec);
        }

        return $recommendations;
    }
}