<?php

/**
 * Category API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Category.php';

class CategoryAPI
{
    private $categoryModel;
    private $db;

    public function __construct()
    {
        $this->categoryModel = new Category();
        $this->db = Database::getInstance()->getConnection();
        require_login();
    }

    public function getAll()
    {
        try {
            $categories = $this->categoryModel->getAll();
            jsonResponse(['success' => true, 'data' => $categories]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }

    public function create()
    {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }

        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            errorResponse('Category name is required', 400);
        }

        try {
            $data = [
                'name' => $name,
                'description' => $_POST['description'] ?? null
            ];

            $result = $this->categoryModel->create($data);
            if ($result) {
                $categoryId = $this->db->lastInsertId();  // ✅ Get the ID
                jsonResponse([
                    'success' => true,
                    'message' => 'Category added successfully',
                    'data' => ['id' => $categoryId]  // ✅ Return ID
                ]);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
}
