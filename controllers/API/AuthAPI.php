<?php
/**
 * Authentication API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Member.php';

class AuthAPI {
    private $auth;
    private $userModel;
    private $memberModel;
    
    public function __construct() {
        $this->auth = auth();
        $this->userModel = new User();
        $this->memberModel = new Member();
    }
    
    /**
     * User login
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']) ? true : false;
        
        if (empty($username) || empty($password)) {
            errorResponse('Username and password are required', 400);
        }
        
        $result = $this->auth->login($username, $password, $remember);
        
        if ($result['success']) {
            log_activity($result['user']['id'], 'login', 'User logged in via API');
            jsonResponse($result);
        } else {
            errorResponse($result['message'], 401);
        }
    }
    
    /**
     * User logout
     */
    public function logout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        $result = $this->auth->logout();
        jsonResponse($result);
    }
    
    /**
     * User registration
     */
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        $required = ['username', 'email', 'password', 'full_name', 'role'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                errorResponse("Field '$field' is required", 400);
            }
        }
        
        // Check if username exists
        if ($this->userModel->getByUsername($_POST['username'])) {
            errorResponse('Username already taken', 400);
        }
        
        // Check if email exists
        if ($this->userModel->getByEmail($_POST['email'])) {
            errorResponse('Email already registered', 400);
        }
        
        // Validate password strength
        if (strlen($_POST['password']) < 8) {
            errorResponse('Password must be at least 8 characters', 400);
        }
        
        try {
            // Create user
            $userData = [
                'username' => $_POST['username'],
                'email' => $_POST['email'],
                'password' => $_POST['password'],
                'full_name' => $_POST['full_name'],
                'role' => $_POST['role'],
                'department' => $_POST['department'] ?? null,
                'major' => $_POST['major'] ?? null,
                'course' => $_POST['course'] ?? null,
                'year_level' => $_POST['year_level'] ?? null,
                'student_id' => $_POST['student_id'] ?? null,
                'phone' => $_POST['phone'] ?? null,
                'address' => $_POST['address'] ?? null
            ];
            
            if ($this->userModel->create($userData)) {
                // Get the database connection and last insert ID
                $db = Database::getInstance()->getConnection();
                $userId = $db->lastInsertId();
                
                // Create member record
                $memberData = [
                    'user_id' => $userId,
                    'membership_number' => generateMembershipNumber(),
                    'membership_type' => $_POST['role'] === 'teacher' ? 'teacher' : 'student',
                    'join_date' => date('Y-m-d'),
                    'borrow_limit' => $_POST['role'] === 'teacher' ? 10 : 5
                ];
                $this->memberModel->create($memberData);
                
                log_activity($userId, 'register', 'New user registered');
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Registration successful. Please login.'
                ]);
            } else {
                errorResponse('Registration failed', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Forgot password
     */
    public function forgotPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        $email = $_POST['email'] ?? '';
        if (empty($email) || !validateEmail($email)) {
            errorResponse('Valid email is required', 400);
        }
        
        $result = $this->auth->resetPassword($email);
        jsonResponse($result);
    }
    
    /**
     * Reset password
     */
    public function resetPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($token)) {
            errorResponse('Reset token is required', 400);
        }
        
        if (strlen($password) < 8) {
            errorResponse('Password must be at least 8 characters', 400);
        }
        
        if ($password !== $confirmPassword) {
            errorResponse('Passwords do not match', 400);
        }
        
        $result = $this->auth->updatePasswordWithToken($token, $password);
        jsonResponse($result);
    }

    // =============================================
    // ✅ ADD THIS METHOD - Change Password
    // =============================================

    /**
     * Change password for logged in user
     */
    public function changePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }

        // Verify CSRF token
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        // Require login
        require_login();

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validate input
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            errorResponse('All fields are required', 400);
        }

        if ($newPassword !== $confirmPassword) {
            errorResponse('New passwords do not match', 400);
        }

        if (strlen($newPassword) < 8) {
            errorResponse('New password must be at least 8 characters', 400);
        }

        $userId = get_user_id();
        
        // Verify current password
        $user = $this->userModel->getById($userId);
        if (!$user) {
            errorResponse('User not found', 404);
        }

        if (!password_verify($currentPassword, $user['password_hash'])) {
            errorResponse('Current password is incorrect', 400);
        }

        // Update password
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $result = $this->userModel->update($userId, ['password' => $newPassword]);

        if ($result) {
            log_activity($userId, 'change_password', 'Password changed successfully');
            jsonResponse([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);
        } else {
            errorResponse('Failed to change password', 500);
        }
    }
    
    /**
     * Get current user
     */
    public function getCurrentUser() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        require_login();
        
        $user = $this->auth->getCurrentUser();
        if ($user) {
            jsonResponse([
                'success' => true,
                'data' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name'],
                    'role' => $user['role'],
                    'department' => $user['department'],
                    'major' => $user['major'],
                    'student_id' => $user['student_id'],
                    'phone' => $user['phone'],
                    'profile_image' => $user['profile_image']
                ]
            ]);
        } else {
            errorResponse('User not found', 404);
        }
    }
}