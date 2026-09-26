<?php
/**
 * API: Reports Data
 * GET /api/reports/data.php?type={type}&period={period}
 * 
 * Types:
 *   - full      → Full report (all stats)
 *   - borrowing → Borrowing stats
 *   - fines     → Fine stats
 *   - members   → Member stats
 *   - books     → Book stats
 *   - category  → Category distribution
 *   - monthly   → Monthly trends
 *   - top_books → Top borrowed books
 *   - top_members → Top active members
 *   - overdue   → Overdue list
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Report.php';

require_login();

if (!has_permission('view_reports') && !is_admin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

try {
    $reportModel = new Report();
    $type = $_GET['type'] ?? 'full';
    $period = $_GET['period'] ?? 'all';
    $limit = (int)($_GET['limit'] ?? 10);
    
    $data = [];
    
    switch ($type) {
        case 'borrowing':
            $data = $reportModel->getBorrowingStats($period);
            break;
        case 'fines':
            $data = $reportModel->getFineStats();
            break;
        case 'members':
            $data = $reportModel->getMemberStats();
            break;
        case 'books':
            $data = $reportModel->getBookStats();
            break;
        case 'category':
            $data = $reportModel->getCategoryStats($limit);
            break;
        case 'monthly':
            $data = $reportModel->getMonthlyStats();
            break;
        case 'top_books':
            $data = $reportModel->getTopBooks($limit);
            break;
        case 'top_members':
            $data = $reportModel->getTopMembers($limit);
            break;
        case 'overdue':
            $data = $reportModel->getOverdueList();
            break;
        case 'fines_by_member':
            $data = $reportModel->getFinesByMember();
            break;
        case 'activities':
            $data = $reportModel->getRecentActivities($limit);
            break;
        case 'full':
        default:
            $data = $reportModel->getFullReport($period);
            break;
    }
    
    echo json_encode([
        'success' => true,
        'type' => $type,
        'period' => $period,
        'data' => $data
    ]);
    
} catch (Exception $e) {
    error_log("Reports API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}