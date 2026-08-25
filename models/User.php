<?php
/**
 * User Model
 */

class User {
    private $db;
    private $table = 'users';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT u.*, m.membership_number, m.membership_type 
                FROM {$this->table} u 
                LEFT JOIN members m ON u.id = m.user_id 
                WHERE 1=1";
        $params = [];

        if (!empty($filters['role'])) {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['is_active'])) {
            $sql .= " AND u.is_active = ?";
            $params[] = $filters['is_active'];
        }

        $sql .= " ORDER BY u.created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        $params = [];

        if (!empty($filters['role'])) {
            $sql .= " AND role = ?";
            $params[] = $filters['role'];
        }

        if (!empty($filters['is_active'])) {
            $sql .= " AND is_active = ?";
            $params[] = $filters['is_active'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function getByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    /**
     * ✅ Create new user - Supports all fields
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (username, email, password_hash, full_name, role, department, major, 
                 course, year_level, student_id, phone, address, profile_image, 
                 rfid_uid, is_active, gender, dob, academic_year, class_year, 
                 roll_number, position, staff_id, started_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['username'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['full_name'],
            $data['role'],
            $data['department'] ?? null,
            $data['major'] ?? null,
            $data['course'] ?? null,
            $data['year_level'] ?? null,
            $data['student_id'] ?? null,
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['profile_image'] ?? null,
            $data['rfid_uid'] ?? null,
            $data['is_active'] ?? 1,
            $data['gender'] ?? null,
            $data['dob'] ?? null,
            $data['academic_year'] ?? null,
            $data['class_year'] ?? null,
            $data['roll_number'] ?? null,
            $data['position'] ?? null,
            $data['staff_id'] ?? null,
            $data['started_date'] ?? null
        ]);
    }

    /**
     * ✅ Update user - Complete with ALL fields
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        // ✅ Include ALL fields that can be updated
        $allowedFields = [
            'username', 'email', 'full_name', 'role', 'department', 
            'major', 'course', 'year_level', 'student_id', 'phone', 
            'address', 'profile_image', 'rfid_uid', 'is_active',
            'gender', 'dob', 'academic_year', 'class_year', 
            'roll_number', 'position', 'staff_id', 'started_date'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (isset($data['password']) && !empty($data['password'])) {
            $fields[] = "password_hash = ?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            return true; // Nothing to update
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

    public function updateLastLogin($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET last_login = NOW() WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getByRFID($uid) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE rfid_uid = ?");
        $stmt->execute([$uid]);
        return $stmt->fetch();
    }

    public function getActiveUsers() {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE is_active = 1");
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getRoleCounts() {
        $stmt = $this->db->prepare("SELECT role, COUNT(*) as count FROM {$this->table} GROUP BY role");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}