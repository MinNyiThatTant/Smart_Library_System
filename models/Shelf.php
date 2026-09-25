<?php
/**
 * Shelf Model
 */

class Shelf {
    private $db;
    private $table = 'shelves';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all shelves with book count
     */
    public function getAll($limit = null, $offset = null) {
        $sql = "SELECT s.*, COUNT(b.id) as book_count 
                FROM {$this->table} s
                LEFT JOIN books b ON s.id = b.shelf_id
                WHERE s.status IN ('active', 'full')
                GROUP BY s.id
                ORDER BY s.name";
        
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
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table} WHERE status IN ('active', 'full')");
        return (int)$stmt->fetchColumn();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT s.*, COUNT(b.id) as book_count 
            FROM {$this->table} s
            LEFT JOIN books b ON s.id = b.shelf_id
            WHERE s.id = ?
            GROUP BY s.id
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * ✅ Get by name — case-insensitive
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
     * ✅ Create shelf — table column တွေနဲ့ ကိုက်
     */
    public function create($data) {
        // Duplicate check
        $name = trim($data['name']);
        $existing = $this->getByName($name);
        if ($existing) {
            return (int)$existing['id'];
        }
        
        $sql = "INSERT INTO {$this->table} 
                (name, location, rack_number, capacity, status) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $name,
            $data['location'] ?? null,
            $data['rack_number'] ?? null,
            $data['capacity'] ?? 100,
            $data['status'] ?? 'active'
        ]);
        
        if ($result) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    /**
     * ✅ Update shelf — duplicate check
     */
    public function update($id, $data) {
        // Duplicate check
        if (!empty($data['name'])) {
            $name = trim($data['name']);
            $stmt = $this->db->prepare("
                SELECT * FROM {$this->table} 
                WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND id != ?
            ");
            $stmt->execute([$name, $id]);
            if ($stmt->fetch()) {
                return false;
            }
        }
        
        $fields = [];
        $params = [];

        // ✅ Table column တွေနဲ့ ကိုက်
        $allowedFields = ['name', 'location', 'rack_number', 'capacity', 'status'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) return true;

        $params[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * ✅ Delete shelf — books.shelf_id → NULL အရင်
     */
    public function delete($id) {
        $stmt = $this->db->prepare("UPDATE books SET shelf_id = NULL WHERE shelf_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getBookCount($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM books WHERE shelf_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }
}