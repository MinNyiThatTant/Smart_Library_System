<?php
/**
 * Author Model
 */

class Author {
    private $db;
    private $table = 'authors';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all authors with book count
     */
    public function getAll($limit = null, $offset = null) {
        $sql = "SELECT a.*, COUNT(b.id) as book_count 
                FROM {$this->table} a
                LEFT JOIN books b ON a.id = b.author_id
                GROUP BY a.id
                ORDER BY a.name";
        
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$limit, $offset]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    }

    /**
     * Get count
     */
    public function getCount() {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table}");
        $stmt->execute();
        return (int)$stmt->fetch()['total'];
    }

    /**
     * Get author by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT a.*, COUNT(b.id) as book_count 
            FROM {$this->table} a
            LEFT JOIN books b ON a.id = b.author_id
            WHERE a.id = ?
            GROUP BY a.id
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * ✅ Get author by name — case-insensitive + trimmed
     */
    public function getByName($name) {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE LOWER(TRIM(name)) = LOWER(TRIM(?))
        ");
        $stmt->execute([$name]);
        return $stmt->fetch();
    }

    /**
     * Search authors
     */
    public function search($query) {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE name LIKE ? 
            ORDER BY name 
            LIMIT 20
        ");
        $search = '%' . $query . '%';
        $stmt->execute([$search]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Create author — returns new ID
     */
    public function create($data) {
        // ✅ Duplicate check — case-insensitive
        $name = trim($data['name']);
        $existing = $this->getByName($name);
        if ($existing) {
            return (int)$existing['id'];
        }
        
        $sql = "INSERT INTO {$this->table} 
                (name, biography, birth_date, death_date, nationality, website, email) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $name,
            $data['biography'] ?? null,
            $data['birth_date'] ?? null,
            $data['death_date'] ?? null,
            $data['nationality'] ?? null,
            $data['website'] ?? null,
            $data['email'] ?? null
        ]);
        
        if ($result) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    /**
     * ✅ Update author — duplicate check
     */
    public function update($id, $data) {
        // ✅ Duplicate check
        if (!empty($data['name'])) {
            $name = trim($data['name']);
            $stmt = $this->db->prepare("
                SELECT * FROM {$this->table} 
                WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND id != ?
            ");
            $stmt->execute([$name, $id]);
            if ($stmt->fetch()) {
                return false;   // ✅ Duplicate
            }
        }
        
        $fields = [];
        $params = [];

        $allowedFields = ['name', 'biography', 'birth_date', 'death_date', 'nationality', 'website', 'email'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return true;
        }

        $params[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * ✅ Delete author — books.author_id → NULL အရင်
     */
    public function delete($id) {
        $stmt = $this->db->prepare("UPDATE books SET author_id = NULL WHERE author_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Get top authors
     */
    public function getTopAuthors($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT a.*, COUNT(b.id) as book_count, SUM(b.borrow_count) as total_borrows
            FROM {$this->table} a
            INNER JOIN books b ON a.id = b.author_id
            GROUP BY a.id
            ORDER BY total_borrows DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get book count for author
     */
    public function getBookCount($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM books WHERE author_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }
}