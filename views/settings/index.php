<?php
/**
 * Settings View
 */
$page_title = 'Settings';
$active_page = 'settings';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$settingModel = new Setting();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $_SESSION['flash_error'] = 'CSRF token validation failed';
        header('Location: ' . APP_URL . '/views/settings/');
        exit;
    }
    
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $settingKey = substr($key, 8);
            $settingModel->set($settingKey, $value);
        }
    }
    
    $_SESSION['flash_success'] = 'Settings updated successfully!';
    header('Location: ' . APP_URL . '/views/settings/');
    exit;
}

$settings = $settingModel->getAll();
$categories = $settingModel->getCategories();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">System Settings</h1>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Categories</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($categories as $category): ?>
                        <a href="#section-<?php echo $category; ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-folder me-2"></i><?php echo ucfirst($category); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <form method="POST" action="">
            <?php echo csrf_field(); ?>
            
            <?php foreach ($categories as $category): ?>
                <div class="card shadow mb-4" id="section-<?php echo $category; ?>">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary"><?php echo ucfirst($category); ?> Settings</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($settings as $setting): ?>
                            <?php if ($setting['category'] === $category): ?>
                                <div class="mb-3">
                                    <label class="form-label">
                                        <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                                    </label>
                                    <?php if ($setting['setting_type'] === 'boolean'): ?>
                                        <select name="setting_<?php echo $setting['setting_key']; ?>" class="form-select">
                                            <option value="true" <?php echo $setting['setting_value'] === 'true' ? 'selected' : ''; ?>>Yes</option>
                                            <option value="false" <?php echo $setting['setting_value'] === 'false' ? 'selected' : ''; ?>>No</option>
                                        </select>
                                    <?php elseif ($setting['setting_type'] === 'text'): ?>
                                        <textarea name="setting_<?php echo $setting['setting_key']; ?>" class="form-control" rows="3"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                    <?php else: ?>
                                        <input type="text" name="setting_<?php echo $setting['setting_key']; ?>" 
                                               class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php endif; ?>
                                    <?php if ($setting['description']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>