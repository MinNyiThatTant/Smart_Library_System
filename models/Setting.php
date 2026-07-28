<?php
/**
 * Setting Model
 */

class Setting {
    private $db;
    private $table = 'settings';
    private $cache = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->loadAll();
    }

    private function loadAll() {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM {$this->table}");
        $stmt->execute();
        $settings = $stmt->fetchAll();
        
        foreach ($settings as $setting) {
            $this->cache[$setting['setting_key']] = $setting['setting_value'];
        }
    }

    public function get($key, $default = null) {
        return $this->cache[$key] ?? $default;
    }

    public function getAll($category = null) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];

        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }

        $sql .= " ORDER BY category, setting_key";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCategories() {
        $stmt = $this->db->prepare("SELECT DISTINCT category FROM {$this->table}");
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'category');
    }

    public function set($key, $value, $category = 'general') {
        $sql = "INSERT INTO {$this->table} (setting_key, setting_value, category) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?, category = ?";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([$key, $value, $category, $value, $category]);

        if ($result) {
            $this->cache[$key] = $value;
        }

        return $result;
    }

    public function update($key, $value) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET setting_value = ? WHERE setting_key = ?");
        $result = $stmt->execute([$value, $key]);

        if ($result) {
            $this->cache[$key] = $value;
        }

        return $result;
    }

    public function delete($key) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE setting_key = ?");
        $result = $stmt->execute([$key]);

        if ($result) {
            unset($this->cache[$key]);
        }

        return $result;
    }

    public function getSettingsForCategory($category) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE category = ? ORDER BY setting_key");
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    }

    public function getAsArray() {
        return $this->cache;
    }

    public function refresh() {
        $this->cache = [];
        $this->loadAll();
    }

    public function getLibraryName() {
        return $this->get('library_name', 'Smart Library System');
    }

    public function getLibraryEmail() {
        return $this->get('library_email', 'library@example.com');
    }

    public function getLibraryPhone() {
        return $this->get('library_phone', '+1234567890');
    }

    public function getLibraryAddress() {
        return $this->get('library_address', '123 Library Street');
    }

    public function getFinePerDay() {
        return floatval($this->get('fine_per_day', '1.00'));
    }

    public function getMaxBorrowDays() {
        return intval($this->get('max_borrow_days', '14'));
    }

    public function getMaxBorrowLimit() {
        return intval($this->get('max_borrow_limit', '5'));
    }

    public function getGracePeriod() {
        return intval($this->get('grace_period_days', '3'));
    }

    public function getMaxRenewals() {
        return intval($this->get('max_renewal_count', '2'));
    }

    public function isMaintenanceMode() {
        return $this->get('maintenance_mode', 'false') === 'true';
    }

    public function isDarkMode() {
        return $this->get('dark_mode_enabled', 'false') === 'true';
    }

    public function getSessionTimeout() {
        return intval($this->get('session_timeout', '3600'));
    }

    public function getMaxLoginAttempts() {
        return intval($this->get('max_login_attempts', '5'));
    }

    public function getBlockDuration() {
        return intval($this->get('block_duration_minutes', '30'));
    }
}