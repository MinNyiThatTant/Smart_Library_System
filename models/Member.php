<?php

/**
 * Member Model
 */

class Member
{
    private $db;
    private $table = 'members';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all members with filters - FIXED SEARCH
     */
    public function getAll($limit = null, $offset = null, $filters = [])
    {
        $sql = "SELECT m.*, u.full_name, u.email, u.phone, u.address, u.department, 
                   u.major, u.course, u.year_level, u.student_id, u.profile_image,
                   u.last_login, u.is_active, u.role, u.gender, u.dob,
                   u.academic_year, u.class_year, u.roll_number,
                   u.position, u.staff_id, u.started_date
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE 1=1";
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $sql .= " AND (
            u.full_name LIKE ? 
            OR u.email LIKE ? 
            OR m.membership_number LIKE ? 
            OR u.student_id LIKE ?
            OR u.username LIKE ?
            OR u.phone LIKE ?
        )";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['membership_type'])) {
            $sql .= " AND m.membership_type = ?";
            $params[] = $filters['membership_type'];
        }

        if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
            $sql .= " AND m.is_verified = ?";
            $params[] = (int)$filters['is_verified'];
        }

        if (!empty($filters['department'])) {
            $sql .= " AND u.department = ?";
            $params[] = $filters['department'];
        }

        $sql .= " ORDER BY m.created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)$offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get member count with filters - FIXED SEARCH
     */
    public function getCount($filters = [])
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE 1=1";
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $sql .= " AND (
            u.full_name LIKE ? 
            OR u.email LIKE ? 
            OR m.membership_number LIKE ?
            OR u.student_id LIKE ?
            OR u.username LIKE ?
            OR u.phone LIKE ?
        )";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['membership_type'])) {
            $sql .= " AND m.membership_type = ?";
            $params[] = $filters['membership_type'];
        }

        if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
            $sql .= " AND m.is_verified = ?";
            $params[] = (int)$filters['is_verified'];
        }

        if (!empty($filters['department'])) {
            $sql .= " AND u.department = ?";
            $params[] = $filters['department'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }

    /**
     * Get member by ID with user data
     */
    public function getById($id)
{
    $stmt = $this->db->prepare("
        SELECT 
            m.*,
            u.id AS user_id,
            u.username,
            u.email,
            u.full_name,
            u.role,
            u.department,
            u.major,
            u.course,
            u.year_level,
            u.student_id,
            u.phone,
            u.address,
            u.profile_image,
            u.rfid_uid,
            u.is_active,
            u.last_login,
            u.academic_year,
            u.class_year,
            u.roll_number,
            u.position,
            u.staff_id,
            u.started_date,
            u.gender,
            u.dob
        FROM {$this->table} m
        INNER JOIN users u ON m.user_id = u.id
        WHERE m.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

    /**
     * Get member by user ID
     */
    public function getByUserId($userId)
{
    $stmt = $this->db->prepare("
        SELECT 
            m.*,
            u.id AS user_id,
            u.username,
            u.email,
            u.full_name,
            u.role,
            u.department,
            u.major,
            u.course,
            u.year_level,
            u.student_id,
            u.phone,
            u.address,
            u.profile_image,
            u.rfid_uid,
            u.is_active,
            u.last_login,
            u.academic_year,
            u.class_year,
            u.roll_number,
            u.position,
            u.staff_id,
            u.started_date,
            u.gender,
            u.dob
        FROM {$this->table} m
        INNER JOIN users u ON m.user_id = u.id
        WHERE m.user_id = ?
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

    /**
     * Get member by membership number
     */
    public function getByMembershipNumber($number)
{
    $stmt = $this->db->prepare("
        SELECT 
            m.*,
            u.id AS user_id,
            u.username,
            u.email,
            u.full_name,
            u.role,
            u.department,
            u.major,
            u.course,
            u.year_level,
            u.student_id,
            u.phone,
            u.address,
            u.profile_image,
            u.rfid_uid,
            u.is_active,
            u.last_login,
            u.academic_year,
            u.class_year,
            u.roll_number,
            u.position,
            u.staff_id,
            u.started_date,
            u.gender,
            u.dob
        FROM {$this->table} m
        INNER JOIN users u ON m.user_id = u.id
        WHERE m.membership_number = ?
    ");
    $stmt->execute([$number]);
    return $stmt->fetch();
}

    /**
     * Get member by RFID card
     */
    public function getByRFID($rfid)
{
    $stmt = $this->db->prepare("
        SELECT 
            m.*,
            u.id AS user_id,
            u.username,
            u.email,
            u.full_name,
            u.role,
            u.department,
            u.major,
            u.course,
            u.year_level,
            u.student_id,
            u.phone,
            u.address,
            u.profile_image,
            u.rfid_uid,
            u.is_active,
            u.last_login,
            u.academic_year,
            u.class_year,
            u.roll_number,
            u.position,
            u.staff_id,
            u.started_date,
            u.gender,
            u.dob
        FROM {$this->table} m
        INNER JOIN users u ON m.user_id = u.id
        WHERE m.rfid_card_number = ? OR u.rfid_uid = ?
    ");
    $stmt->execute([$rfid, $rfid]);
    return $stmt->fetch();
}

    /**
     * Search members by name, email, membership number, etc.
     * @param string $query Search term
     * @return array Members found
     */
    public function search($query) {
        $search = '%' . $query . '%';
        $stmt = $this->db->prepare("
            SELECT m.*, u.full_name, u.email, u.phone, u.profile_image, 
                   u.department, u.major, u.role
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE u.full_name LIKE ? 
               OR m.membership_number LIKE ?
               OR u.email LIKE ?
               OR u.phone LIKE ?
               OR m.rfid_card_number LIKE ?
               OR u.username LIKE ?
               OR u.student_id LIKE ?
            ORDER BY u.full_name ASC
            LIMIT 20
        ");
        $stmt->execute([$search, $search, $search, $search, $search, $search, $search]);
        return $stmt->fetchAll();
    }

    /**
     * ✅ Create new member with user account
     * Returns: array with member_id and user_id on success, false on failure
     */
    public function create($data)
    {
        error_log("=== MEMBER CREATE START ===");
        error_log("Data: " . print_r($data, true));

        $this->db->beginTransaction();
        try {
            // ✅ Create user first using User model
            $userModel = new User();
            
            // ✅ Prepare user data
            $userData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'], // Will be hashed in User model
                'full_name' => $data['full_name'],
                'role' => $data['membership_type'] === 'teacher' ? 'teacher' : 'student',
                'department' => $data['department'] ?? null,
                'major' => $data['major'] ?? null,
                'course' => $data['course'] ?? null,
                'year_level' => $data['year_level'] ?? null,
                'student_id' => $data['student_id'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'gender' => $data['gender'] ?? null,
                'dob' => $data['dob'] ?? null,
                'rfid_uid' => $data['rfid_card_number'] ?? null,
                'is_active' => 1
            ];

            // Add student specific fields
            if (($data['membership_type'] ?? '') === 'student') {
                $userData['academic_year'] = $data['academic_year'] ?? null;
                $userData['class_year'] = $data['class_year'] ?? null;
                $userData['roll_number'] = $data['roll_number'] ?? null;
            }

            // Add teacher specific fields
            if (($data['membership_type'] ?? '') === 'teacher') {
                $userData['position'] = $data['position'] ?? null;
                $userData['staff_id'] = $data['staff_id'] ?? null;
                $userData['started_date'] = $data['started_date'] ?? null;
            }

            // ✅ Create user
            $userCreated = $userModel->create($userData);
            if (!$userCreated) {
                throw new Exception('Failed to create user account');
            }

            // ✅ Get the user ID
            $userId = $this->db->lastInsertId();
            error_log("User ID created: " . $userId);

            // ✅ Create member record
            $sql = "INSERT INTO {$this->table} 
                (user_id, membership_number, membership_type, join_date, expiry_date, 
                 borrow_limit, current_borrowed, total_borrowed, total_fines, 
                 outstanding_fines, is_verified, rfid_card_number, 
                 emergency_contact, emergency_phone, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $userId,
                $data['membership_number'] ?? generateMembershipNumber(),
                $data['membership_type'],
                $data['join_date'] ?? date('Y-m-d'),
                $data['expiry_date'] ?? date('Y-m-d', strtotime('+1 year')),
                $data['borrow_limit'] ?? 5,
                0,
                0,
                0,
                0,
                $data['is_verified'] ?? 1,
                $data['rfid_card_number'] ?? null,
                $data['emergency_contact'] ?? null,
                $data['emergency_phone'] ?? null,
                $data['notes'] ?? null
            ]);

            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                error_log("SQL Error: " . print_r($errorInfo, true));
                throw new Exception('Failed to create member record: ' . $errorInfo[2]);
            }

            $this->db->commit();

            // Get the member ID
            $memberId = $this->db->lastInsertId();
            error_log("Member ID created: " . $memberId);

            // ✅ Return both IDs
            return [
                'member_id' => $memberId,
                'user_id' => $userId
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("=== MEMBER CREATE FAILED ===");
            error_log("Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update member
     */
    public function update($id, $data)
    {
        $fields = [];
        $params = [];

        $allowedFields = [
            'membership_type',
            'join_date',
            'expiry_date',
            'borrow_limit',
            'current_borrowed',
            'total_borrowed',
            'total_fines',
            'outstanding_fines',
            'is_verified',
            'rfid_card_number',
            'emergency_contact',
            'emergency_phone',
            'notes'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return true; // Nothing to update
        }

        $params[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete member
     */
    public function delete($id)
    {
        $member = $this->getById($id);
        if (!$member) return false;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);

            $userModel = new User();
            $userModel->delete($member['user_id']);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Check if member can borrow
     */
    public function canBorrow($memberId)
    {
        $member = $this->getById($memberId);
        if (!$member) return false;

        if (!$member['is_active']) return false;
        if (!$member['is_verified']) return false;
        if (($member['current_borrowed'] ?? 0) >= ($member['borrow_limit'] ?? 5)) return false;
        if (($member['outstanding_fines'] ?? 0) > 0) {
            $fineLimit = $this->getFineLimit();
            if (($member['outstanding_fines'] ?? 0) > $fineLimit) return false;
        }
        if (!empty($member['expiry_date']) && strtotime($member['expiry_date']) < time()) {
            return false;
        }

        return true;
    }

    /**
     * Get fine limit from settings
     */
    public function getFineLimit()
    {
        try {
            $settings = new Setting();
            $limit = $settings->get('max_fine_limit', '10.00');
            return floatval($limit);
        } catch (Exception $e) {
            return 10.00;
        }
    }

    /**
     * Update borrow count
     */
    public function updateBorrowCount($memberId, $increment = true)
{
    // ✅ Increment — total_borrowed ပါ တိုး
    // ✅ Decrement — current_borrowed ကို 0 အောက် မကျ
    if ($increment) {
        $sql = "UPDATE {$this->table} SET 
                current_borrowed = current_borrowed + 1,
                total_borrowed = total_borrowed + 1
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$memberId]);
    } else {
        // ✅ GREATEST(0, current_borrowed - 1) — negative မဖြစ်
        $sql = "UPDATE {$this->table} SET 
                current_borrowed = GREATEST(0, current_borrowed - 1)
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$memberId]);
    }
}

    /**
     * Update fines
     */
    public function updateFines($memberId, $amount, $operation = 'add')
    {
        $sign = $operation === 'add' ? 1 : -1;
        $sql = "UPDATE {$this->table} SET 
                total_fines = total_fines + (? * ?),
                outstanding_fines = outstanding_fines + (? * ?)
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$amount, $sign, $amount, $sign, $memberId]);
    }

    /**
     * Get current borrowings for a member
     */
    public function getCurrentBorrowings($memberId)
    {
        $stmt = $this->db->prepare("
            SELECT b.*, bk.title, bk.isbn, bk.barcode,
                   bc.copy_number, bc.barcode as copy_barcode,
                   DATEDIFF(CURDATE(), b.due_date) as days_overdue
            FROM borrowings b
            INNER JOIN books bk ON b.book_id = bk.id
            INNER JOIN book_copies bc ON b.book_copy_id = bc.id
            WHERE b.member_id = ? AND b.status IN ('borrowed', 'overdue')
            ORDER BY b.due_date ASC
        ");
        $stmt->execute([$memberId]);
        return $stmt->fetchAll();
    }

    /**
     * Update user data for a member
     */
    public function updateUserData($memberId, $userData)
    {
        $member = $this->getById($memberId);
        if (!$member) return false;

        $userModel = new User();
        return $userModel->update($member['user_id'], $userData);
    }


    /**
 * DataTable Server-side: Get members
 */
public function getForDataTable($params = [])
{
    $start  = isset($params['start']) ? (int)$params['start'] : 0;
    $length = isset($params['length']) ? (int)$params['length'] : 25;
    $search = $params['search']['value'] ?? '';
    $orderColumn = $params['order'][0]['column'] ?? 0;
    $orderDir = strtoupper($params['order'][0]['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

    $columns = [
        0 => 'm.id',
        1 => 'u.profile_image',
        2 => 'u.full_name',
        3 => 'm.membership_number',
        4 => 'm.membership_type',
        5 => 'u.department',
        6 => 'm.rfid_card_number',
        7 => 'm.current_borrowed',
        8 => 'm.is_verified',
    ];
    $orderBy = $columns[$orderColumn] ?? 'm.id';

    $sql = "SELECT m.*, u.full_name, u.email, u.phone, u.department, 
                   u.profile_image, u.is_active, u.student_id, u.username
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE 1=1";
    $whereParams = [];

    // ✅ Global search
    if (!empty($search)) {
        $s = '%' . $search . '%';
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? 
                       OR m.membership_number LIKE ? OR u.student_id LIKE ? 
                       OR u.username LIKE ? OR u.phone LIKE ?)";
        $whereParams = array_merge($whereParams, [$s, $s, $s, $s, $s, $s]);
    }

    // ✅ Custom filters
    if (!empty($params['filters']['search'])) {
        $s = '%' . $params['filters']['search'] . '%';
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? 
                       OR m.membership_number LIKE ? OR u.student_id LIKE ?)";
        $whereParams = array_merge($whereParams, [$s, $s, $s, $s]);
    }
    if (!empty($params['filters']['membership_type'])) {
        $sql .= " AND m.membership_type = ?";
        $whereParams[] = $params['filters']['membership_type'];
    }
    if (isset($params['filters']['is_verified']) && $params['filters']['is_verified'] !== '') {
        $sql .= " AND m.is_verified = ?";
        $whereParams[] = (int)$params['filters']['is_verified'];
    }
    if (!empty($params['filters']['department'])) {
        $sql .= " AND u.department = ?";
        $whereParams[] = $params['filters']['department'];
    }

    // ✅ Counts
    $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM {$this->table}");
    $stmtCount->execute();
    $recordsTotal = $stmtCount->fetchColumn();

    $countSql = preg_replace('/SELECT .* FROM/', 'SELECT COUNT(*) FROM', $sql);
    $countSql = preg_replace('/ORDER BY .*/', '', $countSql);
    $stmtFiltered = $this->db->prepare($countSql);
    $stmtFiltered->execute($whereParams);
    $recordsFiltered = $stmtFiltered->fetchColumn();

    // ✅ Order + Limit
    $sql .= " ORDER BY $orderBy $orderDir";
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
        'recordsTotal' => (int)$recordsTotal,
        'recordsFiltered' => (int)$recordsFiltered,
        'data' => $data
    ];
}
}