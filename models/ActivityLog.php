<?php
/**
 * ActivityLog Model
 */

class ActivityLog {
    private $db;
    private $table = 'activity_logs';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all logs with user info
     */
    public function getAll($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT al.*, u.full_name as user_name, u.email as user_email, u.role as user_role
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['user_id'])) {
            $sql .= " AND al.user_id = ?";
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['action'])) {
            $sql .= " AND al.action = ?";
            $params[] = $filters['action'];
        }
        if (!empty($filters['severity'])) {
            $sql .= " AND al.severity = ?";
            $params[] = $filters['severity'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(al.created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(al.created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $sql .= " AND (u.full_name LIKE ? OR al.action LIKE ? 
                          OR al.description LIKE ? OR al.request_url LIKE ?)";
            $params = array_merge($params, [$s, $s, $s, $s]);
        }

        $sql .= " ORDER BY al.created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)$offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get count
     */
    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['user_id'])) {
            $sql .= " AND al.user_id = ?";
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['action'])) {
            $sql .= " AND al.action = ?";
            $params[] = $filters['action'];
        }
        if (!empty($filters['severity'])) {
            $sql .= " AND al.severity = ?";
            $params[] = $filters['severity'];
        }
        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $sql .= " AND (u.full_name LIKE ? OR al.action LIKE ? 
                          OR al.description LIKE ? OR al.request_url LIKE ?)";
            $params = array_merge($params, [$s, $s, $s, $s]);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'] ?? 0;
    }

    /**
     * Get by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT al.*, u.full_name as user_name, u.email as user_email
            FROM {$this->table} al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE al.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get distinct actions
     */
    public function getActions() {
        $stmt = $this->db->prepare("SELECT DISTINCT action FROM {$this->table} ORDER BY action");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get statistics
     */
    public function getStatistics() {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN severity = 'info' THEN 1 ELSE 0 END) as info_count,
                SUM(CASE WHEN severity = 'warning' THEN 1 ELSE 0 END) as warning_count,
                SUM(CASE WHEN severity = 'error' THEN 1 ELSE 0 END) as error_count,
                SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_count,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_count
            FROM {$this->table}
        ");
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Delete old logs
     */
    public function deleteOld($days = 90) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->execute([$days]);
        return $stmt->rowCount();
    }

    /**
     * ✅ DataTable Server-side — အပြည့်အစုံ
     */
    public function getForDataTable($params = [])
    {
        $start  = isset($params['start']) ? (int)$params['start'] : 0;
        $length = isset($params['length']) ? (int)$params['length'] : 25;
        $orderColumn = $params['order'][0]['column'] ?? 7;
        $orderDir = strtoupper($params['order'][0]['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

        // ✅ Columns — UI column index → SQL column
        $columns = [
            0 => 'al.id',
            1 => 'u.full_name',
            2 => 'al.action',
            3 => 'al.description',
            4 => 'al.severity',
            5 => 'al.request_url',
            6 => 'al.ip_address',
            7 => 'al.created_at',
        ];
        $orderBy = $columns[$orderColumn] ?? 'al.created_at';

        // Search
        $dtSearch     = $params['search']['value'] ?? '';
        $filterSearch = $params['filters']['search'] ?? '';
        $search = !empty($dtSearch) ? $dtSearch : $filterSearch;

        // recordsTotal
        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM {$this->table}");
        $stmtCount->execute();
        $recordsTotal = (int)$stmtCount->fetchColumn();

        // Base FROM
        $baseFrom = "FROM {$this->table} al
                     LEFT JOIN users u ON al.user_id = u.id
                     WHERE 1=1";

        $whereSql = "";
        $whereParams = [];

        if (!empty($search)) {
            $s = '%' . $search . '%';
            $whereSql .= " AND (u.full_name LIKE ? OR al.action LIKE ? 
                                OR al.description LIKE ? OR al.ip_address LIKE ?
                                OR al.request_url LIKE ?)";
            $whereParams = array_merge($whereParams, [$s, $s, $s, $s, $s]);
        }

        if (!empty($params['filters']['action'])) {
            $whereSql .= " AND al.action = ?";
            $whereParams[] = $params['filters']['action'];
        }
        if (!empty($params['filters']['severity'])) {
            $whereSql .= " AND al.severity = ?";
            $whereParams[] = $params['filters']['severity'];
        }
        if (!empty($params['filters']['user_id'])) {
            $whereSql .= " AND al.user_id = ?";
            $whereParams[] = $params['filters']['user_id'];
        }
        if (!empty($params['filters']['date_from'])) {
            $whereSql .= " AND DATE(al.created_at) >= ?";
            $whereParams[] = $params['filters']['date_from'];
        }
        if (!empty($params['filters']['date_to'])) {
            $whereSql .= " AND DATE(al.created_at) <= ?";
            $whereParams[] = $params['filters']['date_to'];
        }

        // recordsFiltered
        $countSql = "SELECT COUNT(*) " . $baseFrom . $whereSql;
        $stmtFiltered = $this->db->prepare($countSql);
        $stmtFiltered->execute($whereParams);
        $recordsFiltered = (int)$stmtFiltered->fetchColumn();

        // Data query
        $sql = "SELECT al.*, u.full_name as user_name, u.email as user_email, 
                       u.role as user_role
                " . $baseFrom . $whereSql . "
                ORDER BY $orderBy $orderDir";

        if ($length != -1) {
            $sql .= " LIMIT ? OFFSET ?";
            $whereParams[] = $length;
            $whereParams[] = $start;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($whereParams);
        $data = $stmt->fetchAll();

        return [
            'draw' => intval($params['draw'] ?? 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ];
    }
}