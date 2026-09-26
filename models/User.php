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
            return true;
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

        /**
     * ✅ DataTable Server-side — Users
     */
    public function getForDataTable($params = [])
    {
        $start  = isset($params['start']) ? (int)$params['start'] : 0;
        $length = isset($params['length']) ? (int)$params['length'] : 25;
        $orderColumn = $params['order'][0]['column'] ?? 0;
        $orderDir = strtoupper($params['order'][0]['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

        $columns = [
            0 => 'u.id',
            1 => 'u.profile_image',
            2 => 'u.full_name',
            3 => 'u.username',
            4 => 'u.email',
            5 => 'u.role',
            6 => 'u.department',
            7 => 'u.is_active',
            8 => 'u.last_login',
        ];
        $orderBy = $columns[$orderColumn] ?? 'u.id';

        // Search — DataTable + Filter form
        $dtSearch     = $params['search']['value'] ?? '';
        $filterSearch = $params['filters']['search'] ?? '';
        $search = !empty($dtSearch) ? $dtSearch : $filterSearch;

        // recordsTotal
        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM {$this->table}");
        $stmtCount->execute();
        $recordsTotal = (int)$stmtCount->fetchColumn();

        // Base FROM
        $baseFrom = "FROM {$this->table} u WHERE 1=1";
        $whereSql = "";
        $whereParams = [];

        if (!empty($search)) {
            $s = '%' . $search . '%';
            $whereSql .= " AND (u.full_name LIKE ? OR u.username LIKE ? 
                                OR u.email LIKE ? OR u.student_id LIKE ?
                                OR u.staff_id LIKE ? OR u.phone LIKE ?)";
            $whereParams = array_merge($whereParams, [$s, $s, $s, $s, $s, $s]);
        }

        if (!empty($params['filters']['role'])) {
            $whereSql .= " AND u.role = ?";
            $whereParams[] = $params['filters']['role'];
        }
        if (isset($params['filters']['is_active']) && $params['filters']['is_active'] !== '') {
            $whereSql .= " AND u.is_active = ?";
            $whereParams[] = (int)$params['filters']['is_active'];
        }
        if (!empty($params['filters']['department'])) {
            $whereSql .= " AND u.department = ?";
            $whereParams[] = $params['filters']['department'];
        }

        // recordsFiltered
        $countSql = "SELECT COUNT(*) " . $baseFrom . $whereSql;
        $stmtFiltered = $this->db->prepare($countSql);
        $stmtFiltered->execute($whereParams);
        $recordsFiltered = (int)$stmtFiltered->fetchColumn();

        // Data query
        $sql = "SELECT u.* " . $baseFrom . $whereSql . "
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