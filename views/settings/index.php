<?php

/**
 * Settings View — Admin + User
 */
$page_title = 'Settings';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Setting.php';
require_once __DIR__ . '/../../includes/maintenance.php';

require_login();

// Admin/Super Admin — all Settings 
// User — Dark Mode 
$isAdmin = has_role('admin') || has_role('super_admin');

$settingModel = new Setting();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $_SESSION['flash_error'] = 'CSRF token validation failed';
        header('Location: ' . APP_URL . '/views/settings/index.php');
        exit;
    }

    try {
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $settingKey = substr($key, 8);

                // User — dark_mode 
                if (!$isAdmin && $settingKey !== 'dark_mode') {
                    continue;
                }

                $settingModel->set($settingKey, $value);

                // Handle dark_mode cookie
                if ($settingKey === 'dark_mode') {
                    if ($value === 'true') {
                        setcookie('dark_mode', 'enabled', time() + (86400 * 365), '/');
                    } else {
                        setcookie('dark_mode', '', time() - 3600, '/');
                    }
                }
            }
        }
        $_SESSION['flash_success'] = 'Settings updated successfully!';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Failed to update settings: ' . $e->getMessage();
    }

    header('Location: ' . APP_URL . '/views/settings/index.php');
    exit;
}

// Get all settings
$settings = $settingModel->getAll();
$categories = $settingModel->getCategories();

// Check dark mode cookie
$darkModeEnabled = isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'enabled';

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-cog me-2"></i>Settings
    </h1>
    <div>
        <button class="btn btn-<?php echo $darkModeEnabled ? 'light' : 'dark'; ?> me-2" onclick="toggleDarkMode()">
            <i class="fas fa-<?php echo $darkModeEnabled ? 'sun' : 'moon'; ?> me-2"></i>
            <?php echo $darkModeEnabled ? 'Light Mode' : 'Dark Mode'; ?>
        </button>
        <a href="<?php echo APP_URL; ?>/views/dashboard/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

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

<!-- User — show only Dark Mode Card -->
<?php if (!$isAdmin): ?>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-palette me-2"></i>Appearance Settings
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?php echo csrf_field(); ?>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Dark Mode</label>
                            <select name="setting_dark_mode" class="form-select">
                                <option value="false" <?php echo !$darkModeEnabled ? 'selected' : ''; ?>>Disabled (Light Mode)</option>
                                <option value="true" <?php echo $darkModeEnabled ? 'selected' : ''; ?>>Enabled (Dark Mode)</option>
                            </select>
                            <small class="text-muted">Choose your preferred theme</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save me-2"></i>Save Preference
                        </button>
                    </form>

                    <hr>

                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Need to change other settings? Contact your administrator.
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>

    <!-- Admin — all Settings -->
    <div class="row">
        <!-- Sidebar Categories -->
        <div class="col-md-3">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Categories</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($categories as $category): ?>
                            <a href="#section-<?php echo $category; ?>" class="list-group-item list-group-item-action">
                                <i class="fas fa-folder me-2"></i><?php echo ucfirst(str_replace('_', ' ', $category)); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <a href="<?php echo APP_URL; ?>/views/settings/positions.php" class="btn btn-info w-100 mb-2">
                        <i class="fas fa-briefcase me-2"></i>Manage Positions
                    </a>
                    <a href="<?php echo APP_URL; ?>/views/settings/categories.php" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-tags me-2"></i>Manage Categories
                    </a>
                    <a href="<?php echo APP_URL; ?>/views/settings/authors.php" class="btn btn-success w-100 mb-2">
                        <i class="fas fa-user-edit me-2"></i>Manage Authors
                    </a>
                    <a href="<?php echo APP_URL; ?>/views/settings/publishers.php" class="btn btn-info w-100 mb-2">
                        <i class="fas fa-building me-2"></i>Manage Publishers
                    </a>
                    <a href="<?php echo APP_URL; ?>/views/settings/departments.php" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-building me-2"></i>Manage Departments
                    </a>
                    <a href="<?php echo APP_URL; ?>/views/settings/academic_years.php" class="btn btn-info w-100 mb-2">
                        <i class="fas fa-calendar-alt me-2"></i>Manage Academic Years
                    </a>
                    <a href="<?php echo APP_URL; ?>/views/settings/shelves.php" class="btn btn-secondary w-100 mb-2">
                        <i class="fas fa-layer-group me-2"></i>Manage Shelves
                    </a>

                    <hr>

                    <!-- Maintenance Mode Toggle -->
                    <button class="btn btn-<?php echo is_maintenance_mode() ? 'success' : 'secondary'; ?> w-100 mb-2"
                        onclick="toggleMaintenance()">
                        <i class="fas fa-tools me-2"></i>
                        <?php echo is_maintenance_mode() ? 'Disable Maintenance' : 'Enable Maintenance'; ?>
                    </button>

                    <button class="btn btn-danger w-100 mb-2" onclick="clearCache()">
                        <i class="fas fa-trash me-2"></i>Clear Cache
                    </button>
                    <a href="<?php echo APP_URL; ?>/views/settings/backup.php"
                        class="btn btn-warning w-100">
                        <i class="fas fa-database me-2"></i>Backup & Restore
                    </a>

                </div>
            </div>
        </div>

        <!-- Settings Form -->
        <div class="col-md-9">
            <form method="POST" action="">
                <?php echo csrf_field(); ?>

                <?php foreach ($categories as $category): ?>
                    <div class="card shadow mb-4" id="section-<?php echo $category; ?>">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <?php echo ucfirst(str_replace('_', ' ', $category)); ?> Settings
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $categorySettings = array_filter($settings, function ($s) use ($category) {
                                return $s['category'] === $category;
                            });
                            ?>
                            <?php foreach ($categorySettings as $setting): ?>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                                    </label>

                                    <?php if ($setting['setting_type'] === 'boolean'): ?>
                                        <select name="setting_<?php echo $setting['setting_key']; ?>" class="form-select">
                                            <option value="true" <?php echo $setting['setting_value'] === 'true' ? 'selected' : ''; ?>>Yes</option>
                                            <option value="false" <?php echo $setting['setting_value'] === 'false' ? 'selected' : ''; ?>>No</option>
                                        </select>

                                    <?php elseif ($setting['setting_type'] === 'text'): ?>
                                        <textarea name="setting_<?php echo $setting['setting_key']; ?>"
                                            class="form-control" rows="3"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>

                                    <?php elseif ($setting['setting_type'] === 'integer'): ?>
                                        <input type="number" name="setting_<?php echo $setting['setting_key']; ?>"
                                            class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">

                                    <?php elseif ($setting['setting_type'] === 'json'): ?>
                                        <textarea name="setting_<?php echo $setting['setting_key']; ?>"
                                            class="form-control" rows="3"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                        <small class="text-muted">JSON format</small>

                                    <?php else: ?>
                                        <input type="text" name="setting_<?php echo $setting['setting_key']; ?>"
                                            class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php endif; ?>

                                    <?php if ($setting['description']): ?>
                                        <small class="text-muted d-block mt-1"><?php echo htmlspecialchars($setting['description']); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="text-end">
                    <button type="reset" class="btn btn-secondary me-2">
                        <i class="fas fa-undo me-2"></i>Reset
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
    // ============================================
    // TOGGLE DARK MODE
    // ============================================
    function toggleDarkMode() {
        const isDark = document.cookie.includes('dark_mode=enabled');
        const newMode = isDark ? 'disabled' : 'enabled';

        document.cookie = 'dark_mode=' + newMode + '; path=/; max-age=' + (60 * 60 * 24 * 365);
        location.reload();
    }

    // ============================================
    // CLEAR CACHE
    // ============================================
    function clearCache() {
        Swal.fire({
            title: 'Clear Cache?',
            text: 'This will clear all cached data. Are you sure?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, clear it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Clearing Cache...',
                    text: 'Please wait...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                if ('caches' in window) {
                    caches.keys().then(function(names) {
                        for (let name of names) {
                            caches.delete(name);
                        }
                    });
                }

                localStorage.clear();
                sessionStorage.clear();

                setTimeout(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Cache Cleared!',
                        text: 'All cache has been cleared successfully.',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                }, 1000);
            }
        });
    }

    // ============================================
    // BACKUP DATABASE
    // ============================================
    function backupDatabase() {
        Swal.fire({
            title: 'Backup Database?',
            text: 'This will create a backup of the database. Continue?',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, backup now!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Creating Backup...',
                    text: 'Please wait while we create the backup.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const timestamp = new Date().toISOString().slice(0, 10);
                const filename = 'backup_' + timestamp + '.sql';

                window.location.href = APP_URL + '/api/settings/backup?download=1';

                setTimeout(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Backup Started!',
                        text: 'The backup is being downloaded.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }, 2000);
            }
        });
    }

    // ============================================
    // SMOOTH SCROLLING
    // ============================================
    $(document).ready(function() {
        $('.list-group-item').on('click', function(e) {
            e.preventDefault();
            const target = $(this).attr('href');
            if (target && target.startsWith('#')) {
                $('html, body').animate({
                    scrollTop: $(target).offset().top - 80
                }, 600);
            }
        });
    });


    // ============================================
    // TOGGLE MAINTENANCE MODE
    // ============================================
    function toggleMaintenance() {
        const isEnabled = <?php echo is_maintenance_mode() ? 'true' : 'false'; ?>;

        if (isEnabled) {
            // Disable
            Swal.fire({
                title: 'Disable Maintenance?',
                text: 'Users will be able to access the system again.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, disable!',
                confirmButtonColor: '#28a745'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: APP_URL + '/api/settings/maintenance.php',
                        method: 'POST',
                        data: {
                            action: 'disable',
                            csrf_token: CSRF_TOKEN
                        },
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Disabled!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            }
                        }
                    });
                }
            });
        } else {
            // Enable — Get message
            Swal.fire({
                title: 'Enable Maintenance?',
                html: `
                <p class="text-warning">⚠️ Users will not be able to access the system.</p>
                <textarea id="maintenanceMessage" class="form-control mt-3" rows="3" 
                          placeholder="Enter maintenance message...">System is under maintenance. Please try again later.</textarea>
            `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, enable!',
                confirmButtonColor: '#d33',
                preConfirm: () => {
                    return document.getElementById('maintenanceMessage').value;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: APP_URL + '/api/settings/maintenance.php',
                        method: 'POST',
                        data: {
                            action: 'enable',
                            message: result.value,
                            csrf_token: CSRF_TOKEN
                        },
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Enabled!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            }
                        }
                    });
                }
            });
        }
    }
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>