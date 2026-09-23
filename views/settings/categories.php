<?php

/**
 * Categories Management
 */
$page_title = 'Categories';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Category.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to manage categories.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$categoryModel = new Category();
$categories = $categoryModel->getAll();

// ✅ Get book count per category
$db = Database::getInstance()->getConnection();
$stmt = $db->query("
    SELECT c.id, COUNT(b.id) as book_count 
    FROM categories c
    LEFT JOIN books b ON c.id = b.category_id
    GROUP BY c.id
");
$bookCounts = [];
foreach ($stmt->fetchAll() as $row) {
    $bookCounts[$row['id']] = $row['book_count'];
}

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-tags me-2"></i>Categories Management
    </h1>
    <div>
        <button class="btn btn-primary" onclick="showAddCategory()">
            <i class="fas fa-plus me-2"></i>Add Category
        </button>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Settings
        </a>
    </div>
</div>

<!-- Categories Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Categories List</h6>
        <span class="badge bg-primary" id="categoriesCount"><?php echo count($categories); ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="categoriesTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Books</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?php echo $cat['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($cat['description'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $bookCounts[$cat['id']] ?? 0; ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo isset($cat['created_at']) ? date('M d, Y', strtotime($cat['created_at'])) : '-'; ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary edit-category"
                                            data-id="<?php echo $cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($cat['description'] ?? ''); ?>"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-category"
                                            data-id="<?php echo $cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name']); ?>"
                                            data-book-count="<?php echo $bookCounts[$cat['id']] ?? 0; ?>"
                                            title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-tags fa-2x d-block mb-2"></i>
                                No categories found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalTitle">
                    <i class="fas fa-tag me-2"></i>Add Category
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="categoryId">
                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="categoryName" placeholder="Enter category name">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" id="categoryDescription" rows="3" placeholder="Enter description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveCategory()">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // ✅ DataTable
        $('#categoriesTable').DataTable({
            pageLength: 25,
            order: [
                [0, 'asc']
            ],
            columnDefs: [{
                orderable: false,
                targets: [5]
            }],
            language: {
                search: "Search:",
                zeroRecords: "No categories found",
                processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
            }
        });
    });

    // ✅ Show Add Category Modal
    function showAddCategory() {
        $('#categoryId').val('');
        $('#categoryName').val('');
        $('#categoryDescription').val('');
        $('#categoryModalTitle').html('<i class="fas fa-tag me-2"></i>Add Category');
        $('#categoryModal').modal('show');
    }

    // ✅ Edit Category
    $(document).on('click', '.edit-category', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const description = $(this).data('description');

        $('#categoryId').val(id);
        $('#categoryName').val(name);
        $('#categoryDescription').val(description);
        $('#categoryModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Category');
        $('#categoryModal').modal('show');
    });

    // ✅ Save Category (Add/Edit)
    function saveCategory() {
        const id = $('#categoryId').val();
        const name = $('#categoryName').val().trim();
        const description = $('#categoryDescription').val().trim();

        if (!name) {
            Swal.fire('Error', 'Please enter category name.', 'error');
            return;
        }

        const isEdit = id !== '';
        const url = isEdit ?
            APP_URL + '/api/categories/' + id :
            APP_URL + '/api/categories';
        const method = isEdit ? 'PUT' : 'POST';

        Swal.fire({
            title: isEdit ? 'Updating...' : 'Adding...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.ajax({
            url: url,
            method: method,
            data: {
                name: name,
                description: description,
                csrf_token: CSRF_TOKEN
            },
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: isEdit ? 'Updated!' : 'Added!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to save category', 'error');
                }
            },
            error: function(xhr) {
                Swal.close();
                let message = 'Failed to save category';
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) message = response.message;
                } catch (e) {}
                Swal.fire('Error', message, 'error');
            }
        });
    }

    // ✅ Delete Category
    $(document).on('click', '.delete-category', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const bookCount = $(this).data('book-count');

        let warningText = `Delete category "${name}"?`;
        if (bookCount > 0) {
            warningText += `<br><br><strong class="text-danger">⚠️ This category has ${bookCount} book(s).</strong><br>Books will not be deleted but will become uncategorized.`;
        }

        Swal.fire({
            title: 'Are you sure?',
            html: warningText,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: APP_URL + '/api/categories/' + id,
                    method: 'POST', // ✅ POST
                    data: {
                        _method: 'DELETE',
                        csrf_token: CSRF_TOKEN
                    },
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    success: function(response) {
                        Swal.close();
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        let message = 'Failed to delete category';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) message = response.message;
                        } catch (e) {}
                        Swal.fire('Error', message, 'error');
                    }
                });
            }
        });
    });
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>