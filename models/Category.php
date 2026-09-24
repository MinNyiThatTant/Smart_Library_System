<?php
/**
 * Category Model
 */

class Category {
    private $db;
    private $table = 'categories';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all active categories
     */
    public function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = 'active' ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get all categories with book count
     */
    public function getAllWithCount() {
        $stmt = $this->db->prepare("
            SELECT c.*, COUNT(b.id) as book_count 
            FROM {$this->table} c
            LEFT JOIN books b ON c.id = b.category_id
            WHERE c.status = 'active'
            GROUP BY c.id
            ORDER BY c.name
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get category by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get category by name
     */
    public function getByName($name) {
    $stmt = $this->db->prepare("
        SELECT * FROM {$this->table} 
        WHERE LOWER(TRIM(name)) = LOWER(TRIM(?))
    ");
    $stmt->execute([$name]);
    return $stmt->fetch();
}

    /**
     * ✅ Create category — returns new ID
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (name, description, parent_id, status) VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['status'] ?? 'active'
        ]);
        
        if ($result) {
            return (int)$this->db->lastInsertId();   // ✅ ID ပြန်
        }
        return false;
    }

    /**
     * Update category
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        $allowedFields = ['name', 'description', 'parent_id', 'status'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return true;   // Nothing to update
        }

        $params[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * ✅ Delete category — books.category_id → NULL အရင်
     */
    public function delete($id) {
        // ✅ Books ရဲ့ category_id ကို NULL လုပ်ပါ (foreign key safe)
        $stmt = $this->db->prepare("UPDATE books SET category_id = NULL WHERE category_id = ?");
        $stmt->execute([$id]);
        
        // ✅ ပြီးမှ category ဖျက်
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Get sub categories
     */
    public function getSubCategories($parentId) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE parent_id = ? AND status = 'active' ORDER BY name");
        $stmt->execute([$parentId]);
        return $stmt->fetchAll();
    }

    /**
     * Get category tree
     */
    public function getTree() {
        $categories = $this->getAll();
        return $this->buildTree($categories);
    }

    /**
     * Build category tree recursively
     */
    private function buildTree($categories, $parentId = null) {
        $branch = [];
        foreach ($categories as $category) {
            if ($category['parent_id'] == $parentId) {
                $children = $this->buildTree($categories, $category['id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }
        return $branch;
    }

    /**
     * ✅ Get book count for a category
     */
    public function getBookCount($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM books WHERE category_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * ✅ Get total count
     */
    public function getCount() {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table} WHERE status = 'active'");
        return (int)$stmt->fetchColumn();
    }
}