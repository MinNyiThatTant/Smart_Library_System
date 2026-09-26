<?php
/**
 * API: Users (CRUD)
 * 
 * GET    /api/users/index.php?id={id}    → Get one user
 * POST   /api/users/index.php            → Create user
 * PUT    /api/users/index.php?id={id}    → Update user
 * DELETE /api/users/index.php?id={id}    → Delete user
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/User.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$userModel = new User();
$db = Database::getInstance()->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// Method Override
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// Get ID
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
}

try {
    // ============================================
    // ✅ GET — Get one user
    // ============================================
    if ($method === 'GET') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            exit;
        }
        
        $user = $userModel->getById($id);
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        unset($user['password_hash']); // ✅ Security
        echo json_encode(['success' => true, 'data' => $user]);
        exit;
    }
    
    // ============================================
    // ✅ CSRF Verify
    // ============================================
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ============================================
    // ✅ POST — Create user
    // ============================================
    if ($method === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'student';
        
        // Validate
        if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Username, Email, Password, and Full Name are required']);
            exit;
        }
        
        if (strlen($username) < 3) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Username must be at least 3 characters']);
            exit;
        }
        
        if (strlen($password) < 5) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Password must be at least 5 characters']);
            exit;
        }
        
        // Check duplicate
        $existing = $userModel->getByUsername($username);
        if ($existing) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => "Username '{$username}' already exists"]);
            exit;
        }
        
        $existing = $userModel->getByEmail($email);
        if ($existing) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => "Email '{$email}' already exists"]);
            exit;
        }
        
        // Create user
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'full_name' => $fullName,
            'role' => $role,
            'department' => trim($_POST['department'] ?? '') ?: null,
            'phone' => trim($_POST['phone'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'gender' => trim($_POST['gender'] ?? '') ?: null,
            'dob' => !empty($_POST['dob']) ? $_POST['dob'] : null,
            'is_active' => isset($_POST['is_active']) ? 1 : 1
        ];
        
        // Role-specific fields
        if ($role === 'student') {
            $userData['student_id'] = trim($_POST['student_id'] ?? '') ?: null;
            $userData['academic_year'] = trim($_POST['academic_year'] ?? '') ?: null;
            $userData['class_year'] = trim($_POST['class_year'] ?? '') ?: null;
            $userData['roll_number'] = trim($_POST['roll_number'] ?? '') ?: null;
        }
        if ($role === 'teacher' || $role === 'librarian' || $role === 'admin' || $role === 'super_admin') {
            $userData['position'] = trim($_POST['position'] ?? '') ?: null;
            $userData['staff_id'] = trim($_POST['staff_id'] ?? '') ?: null;
            $userData['started_date'] = !empty($_POST['started_date']) ? $_POST['started_date'] : null;
        }
        
        $created = $userModel->create($userData);
        
        if ($created) {
            $newId = $db->lastInsertId();
            log_activity(get_user_id(), 'add_user', "Added user: {$fullName} ({$username})");
            
            echo json_encode([
                'success' => true,
                'message' => 'User created successfully',
                'data' => ['id' => (int)$newId]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create user']);
        }
        exit;
    }
    
    // ============================================
    // ✅ PUT — Update user
    // ============================================
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            exit;
        }
        
        $user = $userModel->getById($id);
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? $user['role'];
        
        if (empty($fullName)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Full Name is required']);
            exit;
        }
        
        // Duplicate email check
        $email = trim($_POST['email'] ?? '');
        if (!empty($email) && $email !== $user['email']) {
            $existing = $userModel->getByEmail($email);
            if ($existing && $existing['id'] != $id) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => "Email '{$email}' already exists"]);
                exit;
            }
        }
        
        // Prepare update data
        $updateData = [
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role,
            'department' => trim($_POST['department'] ?? '') ?: null,
            'phone' => trim($_POST['phone'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'gender' => trim($_POST['gender'] ?? '') ?: null,
            'dob' => !empty($_POST['dob']) ? $_POST['dob'] : null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Role-specific fields
        if ($role === 'student') {
            $updateData['student_id'] = trim($_POST['student_id'] ?? '') ?: null;
            $updateData['academic_year'] = trim($_POST['academic_year'] ?? '') ?: null;
            $updateData['class_year'] = trim($_POST['class_year'] ?? '') ?: null;
            $updateData['roll_number'] = trim($_POST['roll_number'] ?? '') ?: null;
        }
        if (in_array($role, ['teacher', 'librarian', 'admin', 'super_admin'])) {
            $updateData['position'] = trim($_POST['position'] ?? '') ?: null;
            $updateData['staff_id'] = trim($_POST['staff_id'] ?? '') ?: null;
            $updateData['started_date'] = !empty($_POST['started_date']) ? $_POST['started_date'] : null;
        }
        
        $updated = $userModel->update($id, $updateData);
        
        if ($updated) {
            log_activity(get_user_id(), 'edit_user', "Updated user: {$fullName} (ID: $id)");
            echo json_encode(['success' => true, 'message' => 'User updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update user']);
        }
        exit;
    }
    
    // ============================================
    // ✅ DELETE — Delete user
    // ============================================
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            exit;
        }
        
        // ✅ Cannot delete self
        if ($id == get_user_id()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
            exit;
        }
        
        $user = $userModel->getById($id);
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // ✅ Cannot delete super_admin (unless you're super_admin)
        if ($user['role'] === 'super_admin' && !has_role('super_admin')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Cannot delete super admin']);
            exit;
        }
        
        $deleted = $userModel->delete($id);
        
        if ($deleted) {
            log_activity(get_user_id(), 'delete_user', "Deleted user: {$user['full_name']} ({$user['username']})");
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
        }
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Users API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}