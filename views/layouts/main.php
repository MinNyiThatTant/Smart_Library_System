<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= APP_NAME ?> - <?= $page_title ?? 'Dashboard' ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom CSS -->
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <?php if (isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'enabled'): ?>
        <link href="<?= APP_URL ?>/assets/css/dark-mode.css" rel="stylesheet">
    <?php endif; ?>
</head>

<body>
    <?php if (is_logged_in()): ?>
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container-fluid">
                <a class="navbar-brand" href="<?= APP_URL ?>/dashboard/">
                    <i class="fas fa-book-open me-2"></i><?= APP_NAME ?>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'dashboard' ? 'active' : '' ?>" href="<?= APP_URL ?>/dashboard/">
                                <i class="fas fa-chart-pie me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'books' ? 'active' : '' ?>" href="<?= APP_URL ?>/books/">
                                <i class="fas fa-book me-1"></i>Books
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'members' ? 'active' : '' ?>" href="<?= APP_URL ?>/members/">
                                <i class="fas fa-users me-1"></i>Members
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'borrow' ? 'active' : '' ?>" href="<?= APP_URL ?>/borrow/">
                                <i class="fas fa-hand-holding me-1"></i>Borrowing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'returns' ? 'active' : '' ?>" href="<?= APP_URL ?>/borrow/return.php">
                                <i class="fas fa-undo me-1"></i>Returns
                            </a>
                        </li>
                        <!-- <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'ai' ? 'active' : '' ?>" href="<?= APP_URL ?>/ai/">
                                <i class="fas fa-robot me-1"></i>AI
                            </a>
                        </li> -->
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'reports' ? 'active' : '' ?>" href="<?= APP_URL ?>/reports/">
                                <i class="fas fa-file-alt me-1"></i>Reports
                            </a>
                        </li>
                        <?php if (has_role('admin') || has_role('super_admin')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $active_page === 'settings' ? 'active' : '' ?>" href="<?= APP_URL ?>/settings/">
                                    <i class="fas fa-cog me-1"></i>Settings
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link" href="#" id="darkModeToggle">
                                <i class="fas fa-moon"></i>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-bell"></i>
                                <span class="badge bg-danger" id="notificationBadge">0</span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end" id="notificationList" style="width: 350px; max-height: 400px; overflow-y: auto;">
                                <h6 class="dropdown-header">Notifications</h6>
                                <div id="notificationItems">
                                    <div class="text-center text-muted py-3">No notifications</div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-center" href="<?= APP_URL ?>/notifications/">View All</a>
                            </div>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i><?= escape($_SESSION['user_name'] ?? 'User') ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/profile/"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/auth/change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?= APP_URL ?>/views/auth/logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="container-fluid py-4">
            <?php if (hasFlash('success')): ?>
                <?php displayFlash('success', 'success') ?>
            <?php endif; ?>
            <?php if (hasFlash('error')): ?>
                <?php displayFlash('error', 'danger') ?>
            <?php endif; ?>
            <?php if (hasFlash('warning')): ?>
                <?php displayFlash('warning', 'warning') ?>
            <?php endif; ?>
            <?php if (hasFlash('info')): ?>
                <?php displayFlash('info', 'info') ?>
            <?php endif; ?>

            <?= $content ?? '' ?>
        </div>

        <!-- Footer -->
        <footer class="footer bg-light py-3 mt-auto">
            <div class="container text-center">
                <span class="text-muted">&copy; <?= date('Y') ?> <?= APP_NAME ?> v<?= APP_VERSION ?></span>
            </div>
        </footer>

    <?php else: ?>
        <!-- Guest Layout -->
        <div class="container">
            <?= $content ?? '' ?>
        </div>
    <?php endif; ?>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <!-- Custom JS -->
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
    <script src="<?= APP_URL ?>/assets/js/dashboard.js"></script>

    <script>
        // Global CSRF token for AJAX
        const CSRF_TOKEN = '<?= csrf_token() ?>';
        const APP_URL = '<?= APP_URL ?>';

        // Initialize notification polling
        $(document).ready(function() {
            if (typeof loadNotifications === 'function') {
                loadNotifications();
                setInterval(loadNotifications, 30000); // Poll every 30 seconds
            }
        });
    </script>
</body>

</html>