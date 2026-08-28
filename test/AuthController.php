<?php
/**
 * Authentication Controller
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $auth;
    private $userModel;

    public function __construct() {
        $this->auth = auth();
        $this->userModel = new User();
    }

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verify CSRF token
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $remember = isset($_POST['remember']) ? true : false;

            $result = $this->auth->login($username, $password, $remember);

            if ($result['success']) {
                // Log the login
                log_activity($result['user']['id'], 'login', 'User logged in');

                if (isAjax()) {
                    jsonResponse($result);
                } else {
                    $_SESSION['flash_success'] = $result['message'];
                    header('Location: ' . APP_URL . '/dashboard/index.php');
                    exit;
                }
            } else {
                if (isAjax()) {
                    jsonResponse($result, 401);
                } else {
                    $_SESSION['flash_error'] = $result['message'];
                    header('Location: ' . APP_URL . '/login.php');
                    exit;
                }
            }
        }

        // Show login page
        $this->render('auth/login');
    }

    public function logout() {
        $result = $this->auth->logout();
        
        if (isAjax()) {
            jsonResponse($result);
        } else {
            $_SESSION['flash_success'] = 'Logged out successfully';
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }
    }

    public function register() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            // Validate input
            $required = ['username', 'email', 'password', 'full_name', 'role'];
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    jsonResponse(['success' => false, 'message' => "Field '$field' is required"], 400);
                }
            }

            // Check if username exists
            if ($this->userModel->getByUsername($_POST['username'])) {
                jsonResponse(['success' => false, 'message' => 'Username already taken'], 400);
            }

            // Check if email exists
            if ($this->userModel->getByEmail($_POST['email'])) {
                jsonResponse(['success' => false, 'message' => 'Email already registered'], 400);
            }

            // Validate password strength
            if (strlen($_POST['password']) < 8) {
                jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
            }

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
                // Create member record
                $memberModel = new Member();
                $memberData = [
                    'user_id' => $this->db->lastInsertId(),
                    'membership_number' => generateMembershipNumber(),
                    'membership_type' => $_POST['role'] === 'teacher' ? 'teacher' : 'student',
                    'join_date' => date('Y-m-d'),
                    'borrow_limit' => $_POST['role'] === 'teacher' ? 10 : 5
                ];
                $memberModel->create($memberData);

                jsonResponse(['success' => true, 'message' => 'Registration successful. Please login.']);
            } else {
                jsonResponse(['success' => false, 'message' => 'Registration failed'], 500);
            }
        }

        // Show registration page
        $this->render('auth/register');
    }

    public function forgotPassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $email = $_POST['email'] ?? '';
            if (empty($email) || !validateEmail($email)) {
                jsonResponse(['success' => false, 'message' => 'Valid email is required'], 400);
            }

            $result = $this->auth->resetPassword($email);
            jsonResponse($result);
        }

        $this->render('auth/forgot-password');
    }

    public function resetPassword() {
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }

        // Verify token
        $resetData = $this->auth->verifyResetToken($token);
        if (!$resetData) {
            $_SESSION['flash_error'] = 'Invalid or expired reset token';
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (strlen($password) < 8) {
                jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
            }

            if ($password !== $confirmPassword) {
                jsonResponse(['success' => false, 'message' => 'Passwords do not match'], 400);
            }

            $result = $this->auth->updatePasswordWithToken($token, $password);
            jsonResponse($result);
        }

        // Show reset password form
        $this->render('auth/reset-password', ['token' => $token]);
    }

    public function changePassword() {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                jsonResponse(['success' => false, 'message' => 'All fields are required'], 400);
            }

            if ($newPassword !== $confirmPassword) {
                jsonResponse(['success' => false, 'message' => 'New passwords do not match'], 400);
            }

            if (strlen($newPassword) < 8) {
                jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters'], 400);
            }

            $result = $this->auth->changePassword(get_user_id(), $currentPassword, $newPassword);
            jsonResponse($result);
        }

        $this->render('auth/change-password');
    }

    private function render($view, $data = []) {
        extract($data);
        require_once __DIR__ . '/../views/' . $view . '.php';
    }
}