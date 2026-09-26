<?php
// Make sure required files are loaded
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/notifications.php';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <title><?php echo APP_NAME; ?> - <?php echo $page_title ?? 'Dashboard'; ?></title>

    <!-- Library favicon -->
    <link rel="icon" type="image/png" sizes="96x96" href="<?php echo APP_URL; ?>/assets/images/favicon-package/apple-touch-icon.png">
    <link rel="icon" href="<?php echo APP_URL; ?>/assets/images/favicon-package/favicon-96x96.png" type="image/svg+xml" sizes="any">
    <link rel="icon" href="<?php echo APP_URL; ?>/assets/images/favicon-package/favicon.ico">
    <link rel="apple-touch-icon" href="<?php echo APP_URL; ?>/assets/images/favicon-package/apple-touch-icon.png">
    <link rel="manifest" href="<?php echo APP_URL; ?>/assets/images/favicon-package/site.webmanifest">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f172a" media="(prefers-color-scheme: dark)">

    <!-- ========================================== -->
    <!-- ✅ STEP 1: Load CSS                       -->
    <!-- ========================================== -->

    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/all.min.css">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/bootstrap.min.css">

    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/sweetalert2.min.css">

    <!-- ✅ DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">

    <?php if (isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'enabled'): ?>
        <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/dark-mode.css">
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- ✅ STEP 2: Load JS (Correct Order!)       -->
    <!-- ========================================== -->

    <!-- ✅ 1. jQuery FIRST (required for DataTables) -->
    <script src="<?php echo APP_URL; ?>/assets/js/jquery-3.7.0.min.js"></script>

    <!-- ✅ 2. DataTables JS (AFTER jQuery) -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <!-- ========================================== -->
    <!-- ✅ STEP 3: Define Global Variables        -->
    <!-- ========================================== -->
    <script>
        const APP_URL = '<?php echo APP_URL; ?>';
        const BASE_URL = APP_URL;
        const CSRF_TOKEN = '<?php echo csrf_token(); ?>';
        const API_URL = APP_URL + '/api';
        const ASSETS_URL = APP_URL + '/assets';

        window.APP_URL = APP_URL;
        window.BASE_URL = BASE_URL;
        window.API_URL = API_URL;
        window.ASSETS_URL = ASSETS_URL;
        window.CSRF_TOKEN = CSRF_TOKEN;

        console.log('✅ APP_URL:', APP_URL);
        console.log('✅ API_URL:', API_URL);
        console.log('✅ ASSETS_URL:', ASSETS_URL);
        console.log('✅ CSRF_TOKEN:', CSRF_TOKEN);
    </script>

    <style>
        body {
            background: #f8f9fc;
            min-height: 100vh;
        }

        .navbar {
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .container-fluid {
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .border-left-primary {
            border-left: 4px solid #4e73df !important;
        }

        .border-left-success {
            border-left: 4px solid #1cc88a !important;
        }

        .border-left-info {
            border-left: 4px solid #36b9cc !important;
        }

        .border-left-warning {
            border-left: 4px solid #f6c23e !important;
        }

        .border-left-danger {
            border-left: 4px solid #e74a3b !important;
        }

        .text-gray-800 {
            color: #5a5c69;
        }

        .text-xs {
            font-size: 0.7rem;
        }

        .footer {
            background: white;
            padding: 1rem 0;
            border-top: 1px solid #e3e6f0;
            margin-top: 20px;
            text-align: center;
            color: #858796;
        }

        .role-badge {
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .role-badge.super_admin {
            background: #dc3545;
            color: white;
        }

        .role-badge.admin {
            background: #0d6efd;
            color: white;
        }

        .role-badge.librarian {
            background: #0dcaf0;
            color: #000;
        }

        .role-badge.teacher {
            background: #198754;
            color: white;
        }

        .role-badge.student {
            background: #ffc107;
            color: #000;
        }

        /* ✅ Dark Mode Toggle icon */
        #darkModeToggle {
            font-size: 1.1rem;
            transition: transform 0.3s ease;
        }

        #darkModeToggle:hover {
            transform: rotate(20deg);
        }

        /* DataTables custom styling */
        .dataTables_wrapper .dataTables_processing {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 8px;
            z-index: 100;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 15px;
        }

        .dataTables_wrapper .dataTables_info {
            padding-top: 15px;
        }

        .dataTables_wrapper .dataTables_paginate {
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo APP_URL; ?>/views/dashboard/index.php">
                <i class="fas fa-book-open me-2"></i><?php echo APP_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($active_page ?? '') === 'dashboard' ? 'active' : ''; ?>"
                            href="<?php echo APP_URL; ?>/views/dashboard/index.php">
                            <i class="fas fa-chart-pie me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($active_page ?? '') === 'books' ? 'active' : ''; ?>"
                            href="<?php echo APP_URL; ?>/views/books/index.php">
                            <i class="fas fa-book me-1"></i>Books
                        </a>
                    </li>
                    <?php if (is_normal_user()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'my_borrowings' ? 'active' : ''; ?>"
                                href="<?php echo APP_URL; ?>/views/borrow/my_borrowings.php">
                                <i class="fas fa-hand-holding me-1"></i>My Borrowings
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (is_admin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'borrow' ? 'active' : ''; ?>"
                                href="<?php echo APP_URL; ?>/views/borrow/index.php">
                                <i class="fas fa-hand-holding me-1"></i>Borrowing
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (has_permission('view_all_members')): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle <?php echo ($active_page ?? '') === 'members' ? 'active' : ''; ?>"
                                href="#" id="membersDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-users me-1"></i>Members
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/views/members/index.php">
                                        <i class="fas fa-list me-2"></i>Member List
                                    </a></li>
                                <?php if (has_permission('add_member')): ?>
                                    <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/views/auth/register.php">
                                            <i class="fas fa-user-plus me-2"></i>Register New Member
                                        </a></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if (has_permission('view_reports')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'reports' ? 'active' : ''; ?>"
                                href="<?php echo APP_URL; ?>/views/reports/index.php">
                                <i class="fas fa-chart-bar me-1"></i>Reports
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (has_role('admin') || has_role('super_admin')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'logs' ? 'active' : ''; ?>"
                                href="<?php echo APP_URL; ?>/views/logs/index.php">
                                <i class="fas fa-history me-1"></i>Logs
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (has_role('admin') || has_role('super_admin')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'users' ? 'active' : ''; ?>"
                                href="<?php echo APP_URL; ?>/views/users/index.php">
                                <i class="fas fa-users-cog me-1"></i>Users
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (has_permission('manage_settings')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'settings' ? 'active' : ''; ?>"
                                href="<?php echo APP_URL; ?>/views/settings/index.php">
                                <i class="fas fa-cog me-1"></i>Settings
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <ul class="navbar-nav">

                    <!-- ✅ Notifications Bell -->
                    <?php if (is_logged_in()):
                        $unreadCount = function_exists('get_unread_notification_count')
                            ? get_unread_notification_count() : 0;
                        $recentNotifs = function_exists('get_recent_notifications')
                            ? get_recent_notifications(null, 5) : [];
                    ?>
                        <li class="nav-item dropdown me-2">
                            <a class="nav-link dropdown-toggle position-relative" href="#" id="notifDropdown"
                                role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <?php if ($unreadCount > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                        id="notifBadge" style="font-size: 0.65rem;">
                                        <?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="width: 350px; max-height: 450px; overflow-y: auto;">
                                <li class="dropdown-header d-flex justify-content-between align-items-center">
                                    <strong>Notifications</strong>
                                    <?php if ($unreadCount > 0): ?>
                                        <span class="badge bg-danger"><?php echo $unreadCount; ?> new</span>
                                    <?php endif; ?>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <?php if (empty($recentNotifs)): ?>
                                    <li class="text-center text-muted py-3">
                                        <i class="fas fa-bell-slash d-block mb-2"></i>
                                        No notifications
                                    </li>
                                <?php else: ?>
                                    <?php foreach ($recentNotifs as $n):
                                        $typeColors = [
                                            'info' => 'primary',
                                            'success' => 'success',
                                            'warning' => 'warning',
                                            'danger' => 'danger'
                                        ];
                                        $color = $typeColors[$n['type']] ?? 'secondary';
                                    ?>
                                        <li>
                                            <a class="dropdown-item <?php echo !$n['is_read'] ? 'bg-light' : ''; ?>"
                                                href="<?php echo $n['link'] ? APP_URL . $n['link'] : APP_URL . '/views/notifications/index.php'; ?>">
                                                <div class="d-flex">
                                                    <div class="me-2">
                                                        <i class="fas fa-<?php echo $n['icon'] ?? 'bell'; ?> text-<?php echo $color; ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="small fw-bold"><?php echo htmlspecialchars($n['title']); ?></div>
                                                        <div class="small text-muted text-truncate" style="max-width: 250px;">
                                                            <?php echo htmlspecialchars($n['message']); ?>
                                                        </div>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, h:i A', strtotime($n['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item text-center text-primary" href="<?php echo APP_URL; ?>/views/notifications/index.php">
                                        <i class="fas fa-list me-1"></i>View All Notifications
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <!-- ✅ Dark Mode Toggle — User အားလုံး -->
                    <li class="nav-item me-2">
                        <a class="nav-link" href="#" onclick="toggleDarkModeNavbar(); return false;"
                            title="Toggle Dark Mode" id="darkModeToggle">
                            <i class="fas fa-moon" id="darkModeIcon"></i>
                        </a>
                    </li>

                    <li class="nav-item me-2">
                        <span class="navbar-text text-white-50">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                            <span class="role-badge <?php echo $_SESSION['user_role'] ?? 'guest'; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $_SESSION['user_role'] ?? 'Guest')); ?>
                            </span>
                        </span>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-cog"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/views/profile/index.php">
                                    <i class="fas fa-user me-2"></i>My Profile
                                </a></li>
                            <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/views/auth/change-password.php">
                                    <i class="fas fa-key me-2"></i>Change Password
                                </a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="<?php echo APP_URL; ?>/views/auth/logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['flash_success']);
                unset($_SESSION['flash_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['flash_error']);
                unset($_SESSION['flash_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php echo $content ?? ''; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <span>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?></span>
        </div>
    </footer>

    <!-- ========================================== -->
    <!-- ✅ STEP 4: Load Remaining JS              -->
    <!-- ========================================== -->

    <!-- Bootstrap 5 JS -->
    <script src="<?php echo APP_URL; ?>/assets/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 JS -->
    <script src="<?php echo APP_URL; ?>/assets/js/sweetalert2.min.js"></script>

    <!-- ✅ Barcode Scanner -->
    <script src="<?php echo APP_URL; ?>/assets/js/barcode-scanner.js"></script>

    <!-- Custom JS -->
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
    <script src="<?php echo APP_URL; ?>/assets/js/dashboard.js"></script>

    <!-- ========================================== -->
    <!-- ✅ STEP 5: Dark Mode Toggle (NEW)         -->
    <!-- ========================================== -->
    <script>
        // ✅ Toggle Dark Mode — User အားလုံး
        function toggleDarkModeNavbar() {
            const isDark = document.cookie.includes('dark_mode=enabled');
            const newMode = isDark ? 'disabled' : 'enabled';

            // Set cookie — 1 year
            document.cookie = 'dark_mode=' + newMode + '; path=/; max-age=' + (60 * 60 * 24 * 365);

            // Reload page to apply
            location.reload();
        }

        // ✅ Update icon on page load
        $(document).ready(function() {
            const isDark = document.cookie.includes('dark_mode=enabled');
            const icon = $('#darkModeIcon');
            const toggle = $('#darkModeToggle');

            if (isDark) {
                icon.removeClass('fa-moon').addClass('fa-sun');
                toggle.attr('title', 'Switch to Light Mode');
            } else {
                icon.removeClass('fa-sun').addClass('fa-moon');
                toggle.attr('title', 'Switch to Dark Mode');
            }
        });
    </script>

    <!-- ========================================== -->
    <!-- ✅ STEP 6: Resource Check                 -->
    <!-- ========================================== -->
    <script>
        (function() {
            console.log('🔍 Checking loaded resources...');

            if (typeof jQuery === 'undefined') {
                console.warn('⚠️ jQuery not loaded!');
            } else {
                console.log('✅ jQuery loaded (version: ' + jQuery.fn.jquery + ')');
            }

            if (typeof jQuery !== 'undefined' && typeof jQuery.fn.DataTable === 'undefined') {
                console.warn('⚠️ DataTables not loaded!');
            } else if (typeof jQuery !== 'undefined') {
                console.log('✅ DataTables loaded');
            }

            if (typeof Swal === 'undefined') {
                console.warn('⚠️ SweetAlert2 not loaded!');
            } else {
                console.log('✅ SweetAlert2 loaded');
            }

            if (typeof bootstrap === 'undefined') {
                console.warn('⚠️ Bootstrap JS not loaded!');
            } else {
                console.log('✅ Bootstrap JS loaded');
            }

            const faIcons = document.querySelectorAll('.fas, .far, .fab');
            if (faIcons.length > 0) {
                console.log('✅ Font Awesome icons found:', faIcons.length);
            } else {
                console.warn('⚠️ No Font Awesome icons found');
            }

            console.log('✅ Resource check complete');
        })();
    </script>
</body>

</html>