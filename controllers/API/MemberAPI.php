<?php
/**
 * Member API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/User.php';

class MemberAPI {
    private $memberModel;
    private $userModel;
    private $db;
    
    public function __construct() {
        $this->memberModel = new Member();
        $this->userModel = new User();
        $this->db = Database::getInstance()->getConnection();
        require_login();
    }
    
    /**
     * Get all members
     * GET /api/members
     */
    public function getAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $filters = [];
        
        if (!empty($_GET['search'])) {
            $filters['search'] = $_GET['search'];
        }
        if (!empty($_GET['membership_type'])) {
            $filters['membership_type'] = $_GET['membership_type'];
        }
        if (isset($_GET['is_verified']) && $_GET['is_verified'] !== '') {
            $filters['is_verified'] = (int)$_GET['is_verified'];
        }
        
        $members = $this->memberModel->getAll($limit, $offset, $filters);
        $total = $this->memberModel->getCount($filters);
        
        jsonResponse([
            'success' => true,
            'data' => $members,
            'total' => $total,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset
            ]
        ]);
    }
    
    /**
     * Search members
     * GET /api/members/search?q=query
     */
    public function search() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        $query = $_GET['q'] ?? '';
        
        if (empty($query)) {
            errorResponse('Search term is required', 400);
        }
        
        try {
            $members = $this->memberModel->search($query);
            jsonResponse([
                'success' => true,
                'data' => $members
            ]);
        } catch (Exception $e) {
            error_log("Member search error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create new member
     * POST /api/members
     */
    public function create() {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians and admins can add members.', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use POST.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            // ✅ Required fields စစ်
            $required = ['username', 'email', 'password', 'full_name', 'membership_type'];
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    errorResponse("Field '$field' is required", 400);
                }
            }
            
            // ✅ Username/Email ရှိပြီးသားလား စစ်
            if ($this->userModel->getByUsername($_POST['username'])) {
                errorResponse('Username already taken', 400);
            }
            if ($this->userModel->getByEmail($_POST['email'])) {
                errorResponse('Email already registered', 400);
            }
            
            // ✅ Validation
            if (strlen($_POST['password']) < 8) {
                errorResponse('Password must be at least 8 characters', 400);
            }
            
            if (!validateEmail($_POST['email'])) {
                errorResponse('Invalid email format', 400);
            }
            
            // ✅ Member data ပြင်ဆင်
            $memberData = [
                'username' => trim($_POST['username']),
                'email' => trim($_POST['email']),
                'password' => $_POST['password'],
                'full_name' => trim($_POST['full_name']),
                'membership_type' => $_POST['membership_type'],
                'department' => $_POST['department'] ?? null,
                'major' => $_POST['major'] ?? null,
                'course' => $_POST['course'] ?? null,
                'year_level' => !empty($_POST['year_level']) ? (int)$_POST['year_level'] : null,
                'student_id' => $_POST['student_id'] ?? null,
                'phone' => $_POST['phone'] ?? null,
                'address' => $_POST['address'] ?? null,
                'gender' => $_POST['gender'] ?? null,
                'dob' => $_POST['dob'] ?? null,
                'rfid_card_number' => $_POST['rfid_card_number'] ?? null,
                'membership_number' => generateMembershipNumber(),
                'join_date' => date('Y-m-d'),
                'expiry_date' => date('Y-m-d', strtotime('+1 year')),
                'borrow_limit' => $_POST['membership_type'] === 'teacher' ? 10 : 5,
                'is_verified' => isset($_POST['is_verified']) ? (int)$_POST['is_verified'] : 1
            ];
            
            // ✅ Student-specific fields
            if ($_POST['membership_type'] === 'student') {
                $memberData['academic_year'] = $_POST['academic_year'] ?? null;
                $memberData['class_year'] = $_POST['class_year'] ?? null;
                $memberData['roll_number'] = $_POST['roll_number'] ?? null;
            }
            
            // ✅ Teacher-specific fields
            if ($_POST['membership_type'] === 'teacher') {
                $memberData['position'] = $_POST['position'] ?? null;
                $memberData['staff_id'] = $_POST['staff_id'] ?? null;
                $memberData['started_date'] = $_POST['started_date'] ?? null;
            }
            
            // ✅ Member ဖန်တီး
            $result = $this->memberModel->create($memberData);
            
            if (!$result || !is_array($result)) {
                errorResponse('Failed to create member', 500);
            }
            
            // ✅ Activity log
            log_activity(
                get_user_id(), 
                'add_member', 
                "Added member: {$memberData['full_name']} ({$memberData['membership_number']})"
            );
            
            jsonResponse([
                'success' => true,
                'message' => 'Member added successfully',
                'data' => [
                    'member_id' => $result['member_id'],
                    'user_id' => $result['user_id']
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Create member error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Update member
     * PUT /api/members/{id}
     */
    public function update($id) {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use PUT or POST.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            // ✅ PUT data ကို parse
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                parse_str(file_get_contents('php://input'), $putData);
                $_POST = array_merge($_POST, $putData);
            }
            
            // ✅ Member ရှိမရှိ စစ်
            $member = $this->memberModel->getById($id);
            if (!$member) {
                errorResponse('Member not found', 404);
            }
            
            // ✅ Member data ပြင်ဆင် (allowed fields)
            $memberData = [];
            $allowedMemberFields = [
                'membership_type', 'expiry_date', 'borrow_limit',
                'is_verified', 'rfid_card_number', 'emergency_contact',
                'emergency_phone', 'notes'
            ];
            
            foreach ($allowedMemberFields as $field) {
                if (isset($_POST[$field])) {
                    $memberData[$field] = $_POST[$field];
                }
            }
            
            // ✅ User data ပြင်ဆင် (allowed fields)
            $userData = [];
            $allowedUserFields = [
                'full_name', 'email', 'phone', 'address', 'department',
                'major', 'course', 'year_level', 'student_id',
                'gender', 'dob', 'academic_year', 'class_year',
                'roll_number', 'position', 'staff_id', 'started_date'
            ];
            
            foreach ($allowedUserFields as $field) {
                if (isset($_POST[$field])) {
                    $userData[$field] = $_POST[$field];
                }
            }
            
            // ✅ Email uniqueness check (အကယ်၍ email ပြောင်းရင်)
            if (!empty($userData['email']) && $userData['email'] !== $member['email']) {
                $existing = $this->userModel->getByEmail($userData['email']);
                if ($existing && $existing['id'] != $member['user_id']) {
                    errorResponse('Email already in use by another user', 400);
                }
            }
            
            // ✅ Password ပြောင်းချင်ရင်
            if (!empty($_POST['password'])) {
                if (strlen($_POST['password']) < 8) {
                    errorResponse('Password must be at least 8 characters', 400);
                }
                $userData['password'] = $_POST['password'];
            }
            
            $this->db->beginTransaction();
            try {
                // Member update
                if (!empty($memberData)) {
                    $this->memberModel->update($id, $memberData);
                }
                
                // User update
                if (!empty($userData)) {
                    $this->memberModel->updateUserData($id, $userData);
                }
                
                $this->db->commit();
                
                log_activity(
                    get_user_id(), 
                    'edit_member', 
                    "Updated member: {$member['full_name']} (ID: $id)"
                );
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Member updated successfully'
                ]);
            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Update member error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete member
     * DELETE /api/members/{id}
     */
    public function delete($id) {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians and admins can delete members.', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            errorResponse('Method not allowed. Use DELETE.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $member = $this->memberModel->getById($id);
            if (!$member) {
                errorResponse('Member not found', 404);
            }
            
            // ✅ Active borrowings စစ်
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM borrowings 
                WHERE member_id = ? AND status IN ('borrowed', 'overdue')
            ");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] > 0) {
                errorResponse('Cannot delete member with active borrowings. Please return all books first.', 400);
            }
            
            if ($this->memberModel->delete($id)) {
                log_activity(get_user_id(), 'delete_member', "Deleted member: {$member['full_name']} (ID: $id)");
                jsonResponse([
                    'success' => true,
                    'message' => 'Member deleted successfully'
                ]);
            } else {
                errorResponse('Failed to delete member', 500);
            }
        } catch (Exception $e) {
            error_log("Delete member error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
}