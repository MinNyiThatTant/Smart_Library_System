<?php
/**
 * Dashboard Controller
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Borrow.php';
require_once __DIR__ . '/../models/Fine.php';

class DashboardController {
    private $bookModel;
    private $memberModel;
    private $borrowModel;
    private $fineModel;

    public function __construct() {
        $this->bookModel = new Book();
        $this->memberModel = new Member();
        $this->borrowModel = new Borrow();
        $this->fineModel = new Fine();
    }

    public function index() {
        require_login();

        // Statistics
        $stats = $this->getStatistics();
        
        // Recent activities
        $activities = $this->getRecentActivities();
        
        // Charts data
        $chartData = $this->getChartData();
        
        // Overdue books
        $overdueBooks = $this->borrowModel->getOverdueList(5);
        
        // Popular books
        $popularBooks = $this->bookModel->getPopularBooks(5);
        
        // Due soon
        $dueSoon = $this->borrowModel->getDueSoon(3);

        $this->render('dashboard/index', [
            'stats' => $stats,
            'activities' => $activities,
            'chartData' => $chartData,
            'overdueBooks' => $overdueBooks,
            'popularBooks' => $popularBooks,
            'dueSoon' => $dueSoon
        ]);
    }

    private function getStatistics() {
        return [
            'total_books' => $this->bookModel->getTotalBooks(),
            'available_books' => $this->bookModel->getAvailableBooks(),
            'total_members' => $this->memberModel->getActiveMembers(),
            'active_borrowings' => $this->borrowModel->getActiveBorrowings(),
            'overdue_borrowings' => $this->borrowModel->getOverdueBorrowings(),
            'total_borrowings' => $this->borrowModel->getStatistics()['total_borrowings'] ?? 0,
            'pending_fines' => $this->fineModel->getTotalOutstanding(),
            'total_fines_collected' => $this->fineModel->getTotalCollected()
        ];
    }

    private function getRecentActivities($limit = 10) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT al.*, u.full_name 
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    private function getChartData() {
        // Daily borrowings for last 30 days
        $dailyStats = $this->borrowModel->getDailyStats(30);
        
        $dates = [];
        $borrows = [];
        $returns = [];
        
        foreach ($dailyStats as $stat) {
            $dates[] = date('M d', strtotime($stat['date']));
            $borrows[] = (int)$stat['total'];
            $returns[] = (int)$stat['returns'];
        }
        
        // Reverse to get chronological order
        $dates = array_reverse($dates);
        $borrows = array_reverse($borrows);
        $returns = array_reverse($returns);
        
        return [
            'dates' => $dates,
            'borrows' => $borrows,
            'returns' => $returns
        ];
    }

    private function render($view, $data = []) {
        extract($data);
        require_once __DIR__ . '/../views/' . $view . '.php';
    }
}