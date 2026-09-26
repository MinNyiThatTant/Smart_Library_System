<?php
/**
 * API: Update User Profile (User ကိုယ်တိုင်)
 * POST /api/profile/update.php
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

$userId = get_user_id();
$userModel = new User();

try {
    // ✅ CSRF Verify
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ✅ Get user
    $user = $userModel->getById($userId);
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // ✅ Prepare update data
    $updateData = [];
    
    // ✅ Basic fields — User ကိုယ်တိုင် ပြင်ခွင့်
    if (isset($_POST['full_name'])) {
        $updateData['full_name'] = trim($_POST['full_name']);
    }
    if (isset($_POST['phone'])) {
        $updateData['phone'] = trim($_POST['phone']) ?: null;
    }
    if (isset($_POST['department'])) {
        $updateData['department'] = trim($_POST['department']) ?: null;
    }
    if (isset($_POST['address'])) {
        $updateData['address'] = trim($_POST['address']) ?: null;
    }
    if (isset($_POST['gender'])) {
        $updateData['gender'] = trim($_POST['gender']) ?: null;
    }
    if (isset($_POST['dob'])) {
        $updateData['dob'] = !empty($_POST['dob']) ? $_POST['dob'] : null;
    }
    
    // ✅ Student-specific fields
    if ($user['role'] === 'student') {
        if (isset($_POST['academic_year'])) {
            $updateData['academic_year'] = trim($_POST['academic_year']) ?: null;
        }
        if (isset($_POST['class_year'])) {
            $updateData['class_year'] = trim($_POST['class_year']) ?: null;
        }
        if (isset($_POST['roll_number'])) {
            $updateData['roll_number'] = trim($_POST['roll_number']) ?: null;
        }
        if (isset($_POST['student_id'])) {
            $updateData['student_id'] = trim($_POST['student_id']) ?: null;
        }
    }
    
    // ✅ Teacher-specific fields
    if ($user['role'] === 'teacher') {
        if (isset($_POST['position'])) {
            $updateData['position'] = trim($_POST['position']) ?: null;
        }
        if (isset($_POST['staff_id'])) {
            $updateData['staff_id'] = trim($_POST['staff_id']) ?: null;
        }
        if (isset($_POST['started_date'])) {
            $updateData['started_date'] = !empty($_POST['started_date']) ? $_POST['started_date'] : null;
        }
    }
    
    // ✅ Handle Profile Image Upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadProfileImage($_FILES['profile_image']);
        if ($uploadResult['success']) {
            // ✅ Delete old image
            if (!empty($user['profile_image']) && file_exists(BASE_PATH . '/' . $user['profile_image'])) {
                @unlink(BASE_PATH . '/' . $user['profile_image']);
            }
            $updateData['profile_image'] = $uploadResult['path'];
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
            exit;
        }
    }
    
    // ✅ Remove photo
    if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
        if (!empty($user['profile_image']) && file_exists(BASE_PATH . '/' . $user['profile_image'])) {
            @unlink(BASE_PATH . '/' . $user['profile_image']);
        }
        $updateData['profile_image'] = null;
    }
    
    // ✅ Validate full_name
    if (isset($updateData['full_name']) && empty($updateData['full_name'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Full name is required']);
        exit;
    }
    
    // ✅ Update
    if (empty($updateData)) {
        echo json_encode(['success' => true, 'message' => 'No changes to update']);
        exit;
    }
    
    $updated = $userModel->update($userId, $updateData);
    
    if ($updated) {
        // ✅ Update session name
        if (isset($updateData['full_name'])) {
            $_SESSION['user_name'] = $updateData['full_name'];
        }
        
        log_activity($userId, 'update_profile', 'Updated own profile');
        
        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
    }
    
} catch (Exception $e) {
    error_log("Profile update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * ✅ Upload profile image
 */
function uploadProfileImage($file) {
    if ($file['size'] > 2097152) {
        return ['success' => false, 'message' => 'Image size must be less than 2MB'];
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Only JPG, PNG, GIF, WEBP allowed'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . uniqid() . '.' . $extension;
    $uploadPath = BASE_PATH . '/uploads/profiles/';
    
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0777, true);
    }
    
    if (!move_uploaded_file($file['tmp_name'], $uploadPath . $filename)) {
        return ['success' => false, 'message' => 'Failed to upload image'];
    }
    
    return [
        'success' => true,
        'path' => 'uploads/profiles/' . $filename
    ];
}