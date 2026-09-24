<?php
/**
 * Position Model
 */

class Position {
    private $db;
    private $table = 'positions';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all active positions
     */
    public function getAll($forRole = null) {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active'";
        $params = [];
        
        if ($forRole) {
            $sql .= " AND (for_role = ? OR for_role = 'both')";
            $params[] = $forRole;
        }
        
        $sql .= " ORDER BY sort_order ASC, name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get position by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * ✅ Get position by name — case-insensitive + trimmed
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
     * ✅ Create position — returns new ID
     */
    public function create($data) {
        // ✅ Duplicate check
        $name = trim($data['name']);
        $existing = $this->getByName($name);
        if ($existing) {
            return (int)$existing['id'];
        }
        
        $sql = "INSERT INTO {$this->table} 
                (name, description, for_role, sort_order, status) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $name,
            $data['description'] ?? null,
            $data['for_role'] ?? 'both',
            $data['sort_order'] ?? 0,
            $data['status'] ?? 'active'
        ]);
        
        if ($result) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    /**
     * ✅ Update position — duplicate check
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
        $allowedFields = ['name', 'description', 'for_role', 'sort_order', 'status'];
        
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
     * ✅ Delete position — users.position → NULL အရင်
     */
    public function delete($id) {
        $position = $this->getById($id);
        if (!$position) return false;
        
        // ✅ Users ရဲ့ position ကို NULL လုပ်
        $stmt = $this->db->prepare("UPDATE users SET position = NULL WHERE position = ?");
        $stmt->execute([$position['name']]);
        
        // ✅ ပြီးမှ position ဖျက်
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Get count
     */
    public function getCount() {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table} WHERE status = 'active'");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get users count for this position
     */
    public function getUserCount($id) {
        $position = $this->getById($id);
        if (!$position) return 0;
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE position = ?");
        $stmt->execute([$position['name']]);
        return (int)$stmt->fetchColumn();
    }
}