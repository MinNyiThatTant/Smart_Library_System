<?php
/**
 * Publisher Model
 */

class Publisher {
    private $db;
    private $table = 'publishers';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all publishers with book count
     */
    public function getAll($limit = null, $offset = null) {
        $sql = "SELECT p.*, COUNT(b.id) as book_count 
                FROM {$this->table} p
                LEFT JOIN books b ON p.id = b.publisher_id
                GROUP BY p.id
                ORDER BY p.name";
        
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
     * Get publisher by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT p.*, COUNT(b.id) as book_count 
            FROM {$this->table} p
            LEFT JOIN books b ON p.id = b.publisher_id
            WHERE p.id = ?
            GROUP BY p.id
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * ✅ Get publisher by name — case-insensitive + trimmed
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
     * Search publishers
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
     * ✅ Create publisher — returns new ID
     */
    public function create($data) {
    // ✅ Duplicate check — case-insensitive
    $name = trim($data['name']);
    $existing = $this->getByName($name);
    if ($existing) {
        return (int)$existing['id'];
    }
    
    // ✅ publishers table column မှန်
    $sql = "INSERT INTO {$this->table} 
        (name, address, phone, email, website) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = $this->db->prepare($sql);
$result = $stmt->execute([
    $name,
    $data['address'] ?? null,
    $data['phone'] ?? null,
    $data['email'] ?? null,
    $data['website'] ?? null
]);
    
    if ($result) {
        return (int)$this->db->lastInsertId();
    }
    return false;
}

    /**
     * ✅ Update publisher — duplicate check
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
            return false;
        }
    }
    
    $fields = [];
    $params = [];

    // ✅ publishers table column တွေ
    $allowedFields = ['name', 'address', 'phone', 'email', 'website'];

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
     * ✅ Delete publisher — books.publisher_id → NULL အရင်
     */
    public function delete($id) {
        $stmt = $this->db->prepare("UPDATE books SET publisher_id = NULL WHERE publisher_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Get book count for publisher
     */
    public function getBookCount($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM books WHERE publisher_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }
}