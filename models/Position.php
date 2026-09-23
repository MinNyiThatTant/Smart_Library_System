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
     * Get position by name
     */
    public function getByName($name) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE name = ?");
        $stmt->execute([$name]);
        return $stmt->fetch();
    }

    /**
     * Create position
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (name, description, for_role, sort_order, status) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $data['name'],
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
     * Update position
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        $allowedFields = ['name', 'description', 'for_role', 'sort_order', 'status'];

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
     * Delete position
     */
    public function delete($id) {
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
}