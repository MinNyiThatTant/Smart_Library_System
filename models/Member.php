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
     * Get all members with filters
     */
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

        // ✅ FIXED: Search filter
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

        // ✅ FIXED: Search filter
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
            SELECT m.*, u.* 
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
public function getByUserId($userId) {
    $stmt = $this->db->prepare("
        SELECT m.*, u.full_name, u.email, u.phone, u.profile_image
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
            SELECT m.*, u.* 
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
            SELECT m.*, u.* 
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE m.rfid_card_number = ? OR u.rfid_uid = ?
        ");
        $stmt->execute([$rfid, $rfid]);
        return $stmt->fetch();
    }

    /**
     * ✅ Create new member with user account
     * Returns: member_id on success, false on failure
     */
    /**
     * Create new member with user account
     * Returns: member_id on success, false on failure
     */
    /**
     * Create new member with user account
     * Returns: array with member_id and user_id on success, false on failure
     */
    /**
     * Create new member with user account
     * Returns: array with member_id and user_id on success, false on failure
     */
    public function create($data)
    {
        error_log("=== MEMBER CREATE START ===");
        error_log("Data: " . print_r($data, true));

        $this->db->beginTransaction();
        try {
            // Create user first
            $userModel = new User();
            $userData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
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

            $userCreated = $userModel->create($userData);
            if (!$userCreated) {
                throw new Exception('Failed to create user');
            }

            $userId = $this->db->lastInsertId();
            error_log("User ID: " . $userId);

            // Create member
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
                throw new Exception('Failed to create member: ' . $errorInfo[2]);
            }

            $this->db->commit();

            // Get the member ID
            $memberId = $this->db->lastInsertId();
            if ($memberId == 0) {
                $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE user_id = ? ORDER BY id DESC LIMIT 1");
                $stmt->execute([$userId]);
                $row = $stmt->fetch();
                $memberId = $row['id'] ?? 0;
            }

            if ($memberId == 0) {
                throw new Exception('Failed to get member ID');
            }

            error_log("Member ID: " . $memberId . ", User ID: " . $userId);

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
     * Delete member and associated user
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
        $sql = "UPDATE {$this->table} SET 
                current_borrowed = current_borrowed + ?,
                total_borrowed = total_borrowed + 1
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$increment ? 1 : -1, $memberId]);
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
     * Get active members count
     */
    public function getActiveMembers()
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE u.is_active = 1 AND m.is_verified = 1
        ");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get membership type counts
     */
    public function getMembershipTypeCounts()
    {
        $stmt = $this->db->prepare("
            SELECT membership_type, COUNT(*) as count 
            FROM {$this->table} 
            GROUP BY membership_type
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get expiring memberships
     */
    public function getExpiringMemberships($days = 30)
    {
        $stmt = $this->db->prepare("
            SELECT m.*, u.full_name, u.email 
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            WHERE m.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            ORDER BY m.expiry_date ASC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }

    /**
     * Get top readers
     */
    public function getTopReaders($limit = 10)
    {
        $stmt = $this->db->prepare("
            SELECT u.full_name, m.membership_number, m.total_borrowed, 
                   m.total_fines, m.current_borrowed
            FROM {$this->table} m
            INNER JOIN users u ON m.user_id = u.id
            ORDER BY m.total_borrowed DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get borrowing history for a member
     */
    public function getBorrowingHistory($memberId, $limit = 20)
    {
        $stmt = $this->db->prepare("
            SELECT b.*, bk.title, bk.isbn, bk.barcode,
                   bc.copy_number, bc.barcode as copy_barcode
            FROM borrowings b
            INNER JOIN books bk ON b.book_id = bk.id
            INNER JOIN book_copies bc ON b.book_copy_id = bc.id
            WHERE b.member_id = ?
            ORDER BY b.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$memberId, $limit]);
        return $stmt->fetchAll();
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
     * Validate RFID card
     */
    public function validateRFID($rfid)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count 
            FROM {$this->table} 
            WHERE rfid_card_number = ? AND is_verified = 1
        ");
        $stmt->execute([$rfid]);
        $result = $stmt->fetch();
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Get student statistics
     */
    public function getStudentStatistics($department = null)
    {
        $sql = "SELECT 
                    COUNT(*) as total_students,
                    SUM(CASE WHEN m.is_verified = 1 THEN 1 ELSE 0 END) as verified_students,
                    SUM(m.current_borrowed) as total_borrowed,
                    AVG(m.current_borrowed) as avg_borrowed,
                    SUM(m.outstanding_fines) as total_outstanding_fines
                FROM {$this->table} m
                INNER JOIN users u ON m.user_id = u.id
                WHERE m.membership_type = 'student'";

        $params = [];
        if ($department) {
            $sql .= " AND u.department = ?";
            $params[] = $department;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }


    public function search($query)
    {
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
}
