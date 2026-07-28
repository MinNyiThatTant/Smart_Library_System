<?php
$page_title = 'Book Management';
$active_page = 'books';
require_once __DIR__ . '/../includes/auth.php';
require_login();
ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Book Management</h1>
    <div>
        <?php if (has_role('librarian')): ?>
            <a href="<?= APP_URL ?>/books/add.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add Book
            </a>
            <a href="<?= APP_URL ?>/books/import.php" class="btn btn-success">
                <i class="fas fa-file-import me-2"></i>Import
            </a>
            <a href="<?= APP_URL ?>/books/export.php" class="btn btn-info">
                <i class="fas fa-file-export me-2"></i>Export
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Books</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search books..." value="<?= escape($filters['search'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" <?= ($filters['category_id'] ?? '') == $category['id'] ? 'selected' : '' ?>>
                            <?= escape($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="available" <?= ($filters['status'] ?? '') == 'available' ? 'selected' : '' ?>>Available</option>
                    <option value="borrowed" <?= ($filters['status'] ?? '') == 'borrowed' ? 'selected' : '' ?>>Borrowed</option>
                    <option value="reserved" <?= ($filters['status'] ?? '') == 'reserved' ? 'selected' : '' ?>>Reserved</option>
                    <option value="maintenance" <?= ($filters['status'] ?? '') == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-1">
                <a href="<?= APP_URL ?>/books/" class="btn btn-secondary w-100">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Books Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Books List (<?= number_format($pagination['total_items']) ?>)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="booksTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>ISBN</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Copies</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td><?= $book['id'] ?></td>
                            <td>
                                <?php if ($book['cover_image']): ?>
                                    <img src="<?= APP_URL ?>/<?= $book['cover_image'] ?>" alt="Cover" style="width: 50px; height: 70px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary text-white text-center" style="width: 50px; height: 70px; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        No Image
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= escape($book['title']) ?></td>
                            <td><?= escape($book['isbn']) ?></td>
                            <td><?= escape($book['author_name'] ?? 'N/A') ?></td>
                            <td><?= escape($book['category_name'] ?? 'N/A') ?></td>
                            <td><?= $book['total_copies'] ?></td>
                            <td><?= $book['available_copies'] ?></td>
                            <td><?= getStatusBadge($book['status']) ?></td>
                            <td>
                                <a href="<?= APP_URL ?>/books/view.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-info" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (has_role('librarian')): ?>
                                    <a href="<?= APP_URL ?>/books/edit.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="btn btn-sm btn-danger delete-book" data-id="<?= $book['id'] ?>" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= !$pagination['has_previous'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['first_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">First</a>
                    </li>
                    <li class="page-item <?= !$pagination['has_previous'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['previous_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">Previous</a>
                    </li>
                    <li class="page-item active">
                        <span class="page-link"><?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?></span>
                    </li>
                    <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['next_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">Next</a>
                    </li>
                    <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $pagination['last_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">Last</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    // Delete book with confirmation
    $('.delete-book').click(function() {
        const bookId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?= APP_URL ?>/api/books/' + bookId,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire(
                                'Deleted!',
                                response.message,
                                'success'
                            ).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire(
                                'Error!',
                                response.message,
                                'error'
                            );
                        }
                    },
                    error: function() {
                        Swal.fire(
                            'Error!',
                            'Failed to delete book',
                            'error'
                        );
                    }
                });
            }
        });
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>