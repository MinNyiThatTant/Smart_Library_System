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

    public function getCount() {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table}");
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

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

    public function getByName($name) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE name = ?");
        $stmt->execute([$name]);
        return $stmt->fetch();
    }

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

    public function create($data) {
        $sql = "INSERT INTO {$this->table} (name, biography, birth_date, death_date, nationality, website, email) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['name'],
            $data['biography'] ?? null,
            $data['birth_date'] ?? null,
            $data['death_date'] ?? null,
            $data['nationality'] ?? null,
            $data['website'] ?? null,
            $data['email'] ?? null
        ]);
    }

    public function update($id, $data) {
        $fields = [];
        $params = [];

        $allowedFields = ['name', 'biography', 'birth_date', 'death_date', 'nationality', 'website', 'email'];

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

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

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
}