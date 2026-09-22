<?php
// Make sure required files are loaded
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <title><?php echo APP_NAME; ?> - <?php echo $page_title ?? 'Dashboard'; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- ========================================== -->
    <!-- ✅ STEP 1: Load jQuery FIRST              -->
    <!-- ========================================== -->
    <!-- Try CDN first, fallback to local -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"
            onerror="this.onerror=null; this.src='<?php echo APP_URL; ?>/assets/js/jquery-3.7.0.min.js';">
    </script>
    
    <!-- ========================================== -->
    <!-- ✅ STEP 2: Define APP_URL                  -->
    <!-- ========================================== -->
    <script>
        // Use the PHP-defined APP_URL
        const APP_URL = '<?php echo APP_URL; ?>';
        const BASE_URL = APP_URL;
        const CSRF_TOKEN = '<?php echo csrf_token(); ?>';
        const API_URL = APP_URL + '/api';
        const ASSETS_URL = APP_URL + '/assets';
        
        // Make available globally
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
    
    <!-- ========================================== -->
    <!-- ✅ STEP 3: Load CSS                       -->
    <!-- ========================================== -->
    <!-- Bootstrap 5 CSS - Try CDN first -->
    <link id="bootstrap-css" 
          rel="stylesheet" 
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          onerror="this.onerror=null; this.href='<?php echo APP_URL; ?>/assets/css/bootstrap.min.css';">
    
    <!-- Font Awesome 6 - Try CDN first -->
    <link id="fontawesome-css"
          rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          onerror="this.onerror=null; this.href='<?php echo APP_URL; ?>/assets/css/all.min.css';">
    
    <!-- ========================================== -->
    <!-- ✅ STEP 4: Load SweetAlert2 with Fallback  -->
    <!-- ========================================== -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"
            onerror="this.onerror=null; this.src='<?php echo APP_URL; ?>/assets/js/sweetalert2.min.js';">
    </script>
    
    <!-- ========================================== -->
    <!-- ✅ STEP 5: Custom CSS                     -->
    <!-- ========================================== -->
    <link href="<?php echo APP_URL; ?>/assets/css/style.css" rel="stylesheet">
    <?php if (isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'enabled'): ?>
        <link href="<?php echo APP_URL; ?>/assets/css/dark-mode.css" rel="stylesheet">
    <?php endif; ?>
    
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
        .border-left-primary { border-left: 4px solid #4e73df !important; }
        .border-left-success { border-left: 4px solid #1cc88a !important; }
        .border-left-info { border-left: 4px solid #36b9cc !important; }
        .border-left-warning { border-left: 4px solid #f6c23e !important; }
        .border-left-danger { border-left: 4px solid #e74a3b !important; }
        .text-gray-800 { color: #5a5c69; }
        .text-xs { font-size: 0.7rem; }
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
        .role-badge.super_admin { background: #dc3545; color: white; }
        .role-badge.admin { background: #0d6efd; color: white; }
        .role-badge.librarian { background: #0dcaf0; color: #000; }
        .role-badge.teacher { background: #198754; color: white; }
        .role-badge.student { background: #ffc107; color: #000; }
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
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($active_page ?? '') === 'dashboard' ? 'active' : ''; ?>" 
                           href="<?php echo APP_URL; ?>/views/dashboard/index.php">
                            <i class="fas fa-chart-pie me-1"></i>Dashboard
                        </a>
                    </li>

                    <!-- Books -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($active_page ?? '') === 'books' ? 'active' : ''; ?>" 
                           href="<?php echo APP_URL; ?>/views/books/index.php">
                            <i class="fas fa-book me-1"></i>Books
                        </a>
                    </li>

                    <!-- My Borrowings -->
                    <?php if (is_normal_user()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'my_borrowings' ? 'active' : ''; ?>" 
                               href="<?php echo APP_URL; ?>/views/borrow/my_borrowings.php">
                                <i class="fas fa-hand-holding me-1"></i>My Borrowings
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Borrowing Management -->
                    <?php if (is_admin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'borrow' ? 'active' : ''; ?>" 
                               href="<?php echo APP_URL; ?>/views/borrow/index.php">
                                <i class="fas fa-hand-holding me-1"></i>Borrowing Management
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Members -->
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

                    <!-- Reports -->
                    <?php if (has_permission('view_reports')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($active_page ?? '') === 'reports' ? 'active' : ''; ?>" 
                               href="<?php echo APP_URL; ?>/views/reports/index.php">
                                <i class="fas fa-chart-bar me-1"></i>Reports
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Settings -->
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
                            <li><hr class="dropdown-divider"></li>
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
                <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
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
    <!-- ✅ STEP 6: Load Bootstrap JS with Fallback -->
    <!-- ========================================== -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
            onerror="this.onerror=null; this.src='<?php echo APP_URL; ?>/assets/js/bootstrap.bundle.min.js';">
    </script>
    
    <!-- ========================================== -->
    <!-- ✅ STEP 7: Custom JS Files                -->
    <!-- ========================================== -->
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
    <script src="<?php echo APP_URL; ?>/assets/js/dashboard.js"></script>
    
    <!-- ========================================== -->
    <!-- ✅ STEP 8: jQuery Check                   -->
    <!-- ========================================== -->
    <script>
    (function() {
        console.log('🔍 Checking loaded resources...');
        
        // Check jQuery
        if (typeof jQuery === 'undefined') {
            console.warn('⚠️ jQuery not loaded! Loading from local...');
            // Load jQuery from local
            const script = document.createElement('script');
            script.src = '<?php echo APP_URL; ?>/assets/js/jquery-3.7.0.min.js';
            script.onload = function() {
                console.log('✅ jQuery loaded from local');
                // Re-run any jQuery dependent code
                if (typeof $ !== 'undefined') {
                    $(document).ready(function() {
                        console.log('✅ jQuery ready after local load');
                    });
                }
            };
            document.head.appendChild(script);
        } else {
            console.log('✅ jQuery loaded (version: ' + jQuery.fn.jquery + ')');
        }
        
        // Check SweetAlert2
        if (typeof Swal === 'undefined') {
            console.warn('⚠️ SweetAlert2 not loaded!');
        } else {
            console.log('✅ SweetAlert2 loaded');
        }
        
        // Check Bootstrap
        if (typeof bootstrap === 'undefined') {
            console.warn('⚠️ Bootstrap JS not loaded!');
        } else {
            console.log('✅ Bootstrap JS loaded');
        }
        
        // Check Font Awesome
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