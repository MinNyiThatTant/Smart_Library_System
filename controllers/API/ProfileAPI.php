<?php
/**
 * Profile API Controller - Full Version with Session Update
 * 
 * NOTE: RFID Card Number can ONLY be updated by Librarian/Admin
 * This API does NOT allow users to update their own RFID
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Member.php';

class ProfileAPI {
    private $userModel;
    private $memberModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->memberModel = new Member();
        require_login();
    }

    /**
     * Get user profile
     * GET /api/profile
     */
    public function getProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        try {
            $userId = get_user_id();
            $user = $this->userModel->getById($userId);
            $member = $this->memberModel->getByUserId($userId);

            if (!$user) {
                errorResponse('User not found', 404);
            }

            // Remove sensitive data
            unset($user['password_hash']);

            successResponse([
                'user' => $user,
                'member' => $member
            ], 'Profile retrieved successfully');
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Update user profile - Full fields with photo upload
     * POST /api/profile/update
     */
    public function updateProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed. Use POST or PUT', 405);
        }

        // Get data from request
        $input = [];
        if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            parse_str(file_get_contents('php://input'), $input);
        } else {
            $input = $_POST;
        }

        // Log the input for debugging
        error_log("ProfileAPI::updateProfile - Input: " . print_r($input, true));

        // Check CSRF token
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        try {
            $userId = get_user_id();
            $user = $this->userModel->getById($userId);

            if (!$user) {
                errorResponse('User not found', 404);
            }

            // =============================================
            // ✅ Update all user fields (EXCEPT RFID)
            // =============================================
            
            // Personal Information
            $userData = [
                'full_name' => trim($input['full_name'] ?? $user['full_name']),
                'phone' => trim($input['phone'] ?? $user['phone']),
                'address' => trim($input['address'] ?? $user['address']),
                'gender' => trim($input['gender'] ?? $user['gender']),
                'dob' => trim($input['dob'] ?? $user['dob']),
                'department' => trim($input['department'] ?? $user['department'])
            ];

            // Student specific fields
            if ($user['role'] === 'student') {
                $userData['academic_year'] = trim($input['academic_year'] ?? $user['academic_year']);
                $userData['class_year'] = trim($input['class_year'] ?? $user['class_year']);
                $userData['roll_number'] = trim($input['roll_number'] ?? $user['roll_number']);
                $userData['student_id'] = trim($input['student_id'] ?? $user['student_id']);
            }

            // Teacher specific fields
            if ($user['role'] === 'teacher') {
                $userData['position'] = trim($input['position'] ?? $user['position']);
                $userData['staff_id'] = trim($input['staff_id'] ?? $user['staff_id']);
                $userData['started_date'] = trim($input['started_date'] ?? $user['started_date']);
            }

            // =============================================
            // ✅ Handle Profile Image Upload
            // =============================================
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $this->uploadProfileImage($_FILES['profile_image']);
                if ($uploadResult['success']) {
                    // Delete old profile image if exists
                    if (!empty($user['profile_image']) && file_exists(BASE_PATH . '/' . $user['profile_image'])) {
                        @unlink(BASE_PATH . '/' . $user['profile_image']);
                    }
                    $userData['profile_image'] = $uploadResult['path'];
                } else {
                    errorResponse($uploadResult['message'], 400);
                }
            }

            // ✅ Remove photo if requested
            if (isset($input['remove_photo']) && $input['remove_photo'] == '1') {
                if (!empty($user['profile_image']) && file_exists(BASE_PATH . '/' . $user['profile_image'])) {
                    @unlink(BASE_PATH . '/' . $user['profile_image']);
                }
                $userData['profile_image'] = null;
            }

            // Validate required fields
            if (empty($userData['full_name'])) {
                errorResponse('Full name is required', 400);
            }

            // Validate date format if provided
            if (!empty($userData['dob']) && !validateDate($userData['dob'])) {
                errorResponse('Invalid date of birth format', 400);
            }

            // Validate started date if provided (teacher)
            if (!empty($userData['started_date']) && !validateDate($userData['started_date'])) {
                errorResponse('Invalid started date format', 400);
            }

            // Update user in database
            $result = $this->userModel->update($userId, $userData);

            if ($result) {
                // ✅ IMPORTANT: Update session name if changed
                if (isset($userData['full_name']) && !empty($userData['full_name'])) {
                    $_SESSION['user_name'] = $userData['full_name'];
                }

                // Log activity
                log_activity($userId, 'update_profile', 'User updated profile');

                successResponse(null, 'Profile updated successfully');
            } else {
                errorResponse('Failed to update profile - database update failed', 500);
            }
        } catch (Exception $e) {
            error_log("ProfileAPI::updateProfile - Error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Upload profile image
     */
    private function uploadProfileImage($file) {
        // Check file size (max 2MB)
        if ($file['size'] > 2097152) {
            return ['success' => false, 'message' => 'Image size must be less than 2MB'];
        }

        // Check file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'message' => 'Only JPG, PNG, GIF and WEBP images are allowed'];
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'profile_' . uniqid() . '.' . $extension;
        $uploadPath = BASE_PATH . '/uploads/profiles/';

        // Create directory if not exists
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $uploadPath . $filename)) {
            return ['success' => false, 'message' => 'Failed to upload image'];
        }

        return [
            'success' => true,
            'path' => 'uploads/profiles/' . $filename,
            'filename' => $filename
        ];
    }
}