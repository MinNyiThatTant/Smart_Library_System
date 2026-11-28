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

    /**
     * Load all settings into cache
     */
    private function loadAll() {
        try {
            $stmt = $this->db->prepare("SELECT setting_key, setting_value, setting_type FROM {$this->table}");
            $stmt->execute();
            $settings = $stmt->fetchAll();
            
            foreach ($settings as $setting) {
                // Convert value based on type
                $value = $setting['setting_value'];
                if ($setting['setting_type'] === 'boolean') {
                    $value = $value === 'true' ? 'true' : 'false';
                } elseif ($setting['setting_type'] === 'integer') {
                    $value = (int)$value;
                }
                $this->cache[$setting['setting_key']] = $value;
            }
        } catch (Exception $e) {
            error_log("Failed to load settings: " . $e->getMessage());
        }
    }

    /**
     * Get a setting value
     */
    public function get($key, $default = null) {
        return $this->cache[$key] ?? $default;
    }

    /**
     * Get a setting value with type conversion
     */
    public function getValue($key, $default = null) {
        $value = $this->get($key, $default);
        
        // Try to determine type from database
        try {
            $stmt = $this->db->prepare("SELECT setting_type FROM {$this->table} WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetch();
            
            if ($result) {
                switch ($result['setting_type']) {
                    case 'boolean':
                        return $value === 'true' || $value === '1' || $value === 1;
                    case 'integer':
                        return (int)$value;
                    case 'json':
                        return json_decode($value, true);
                    default:
                        return $value;
                }
            }
        } catch (Exception $e) {
            // Fallback to string
        }
        
        return $value;
    }

    /**
     * Get all settings
     */
    public function getAll($category = null) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];

        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }

        $sql .= " ORDER BY category, setting_key";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Failed to get settings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all categories
     */
    public function getCategories() {
        try {
            $stmt = $this->db->prepare("SELECT DISTINCT category FROM {$this->table} ORDER BY category");
            $stmt->execute();
            return array_column($stmt->fetchAll(), 'category');
        } catch (Exception $e) {
            error_log("Failed to get categories: " . $e->getMessage());
            return ['general'];
        }
    }

    /**
     * Set a setting value
     */
    public function set($key, $value, $category = 'general', $type = 'string') {
        try {
            // Check if setting exists
            $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE setting_key = ?");
            $stmt->execute([$key]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Update existing
                $stmt = $this->db->prepare("
                    UPDATE {$this->table} 
                    SET setting_value = ?, updated_at = NOW() 
                    WHERE setting_key = ?
                ");
                $result = $stmt->execute([$value, $key]);
            } else {
                // Insert new
                $stmt = $this->db->prepare("
                    INSERT INTO {$this->table} 
                    (setting_key, setting_value, setting_type, category, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, NOW(), NOW())
                ");
                $result = $stmt->execute([$key, $value, $type, $category]);
            }

            if ($result) {
                // Update cache
                if ($type === 'boolean') {
                    $this->cache[$key] = $value === 'true' ? 'true' : 'false';
                } elseif ($type === 'integer') {
                    $this->cache[$key] = (int)$value;
                } else {
                    $this->cache[$key] = $value;
                }
                return true;
            }
        } catch (Exception $e) {
            error_log("Failed to set setting {$key}: " . $e->getMessage());
        }
        
        return false;
    }

    /**
     * Update a setting value (alias for set)
     */
    public function update($key, $value) {
        return $this->set($key, $value);
    }

    /**
     * Delete a setting
     */
    public function delete($key) {
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE setting_key = ?");
            $result = $stmt->execute([$key]);

            if ($result) {
                unset($this->cache[$key]);
                return true;
            }
        } catch (Exception $e) {
            error_log("Failed to delete setting {$key}: " . $e->getMessage());
        }
        
        return false;
    }

    /**
     * Get settings for a category
     */
    public function getSettingsForCategory($category) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM {$this->table} 
                WHERE category = ? 
                ORDER BY setting_key
            ");
            $stmt->execute([$category]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Failed to get settings for category: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all settings as array
     */
    public function getAsArray() {
        return $this->cache;
    }

    /**
     * Refresh cache
     */
    public function refresh() {
        $this->cache = [];
        $this->loadAll();
    }

    // ============================================
    // ✅ COMMON SETTING GETTERS
    // ============================================
    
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

    /**
 * ✅ Fine per day (MMK)
 */
public function getFinePerDay() {
    return floatval($this->get('fine_per_day', '1000'));  // ✅ 1000 MMK default
}

/**
 * ✅ Max fine amount (MMK)
 */
public function getMaxFineAmount() {
    return floatval($this->get('max_fine_amount', '50000'));  // ✅ 50,000 MMK default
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