<?php
/**
 * Books List View
 */
$page_title = 'Books';
$active_page = 'books';
$breadcrumb = [
    ['label' => 'Books']
];

ob_start();
?>

<div class="card shadow">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Book Management</h6>
        <div>
            <?php if (has_role('librarian')): ?>
                <a href="<?php echo APP_URL; ?>/views/books/add.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> Add Book
                </a>
            <?php endif; ?>
            <button class="btn btn-success btn-sm" onclick="window.location.href='<?php echo APP_URL; ?>/views/books/import.php'">
                <i class="fas fa-file-import me-1"></i> Import
            </button>
            <button class="btn btn-info btn-sm" onclick="window.location.href='<?php echo APP_URL; ?>/views/books/export.php'">
                <i class="fas fa-file-export me-1"></i> Export
            </button>
        </div>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search books..." 
                       value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                            <?php echo ($filters['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="available" <?php echo ($filters['status'] ?? '') == 'available' ? 'selected' : ''; ?>>Available</option>
                    <option value="borrowed" <?php echo ($filters['status'] ?? '') == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                    <option value="reserved" <?php echo ($filters['status'] ?? '') == 'reserved' ? 'selected' : ''; ?>>Reserved</option>
                    <option value="maintenance" <?php echo ($filters['status'] ?? '') == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-1"></i> Filter
                </button>
            </div>
            <div class="col-md-3">
                <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-secondary w-100">
                    <i class="fas fa-undo me-1"></i> Reset
                </a>
            </div>
        </form>

        <!-- Books Table -->
        <div class="table-responsive">
            <table class="table table-hover datatable" id="booksTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Copies</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($books)): ?>
                        <?php foreach ($books as $index => $book): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <?php if ($book['cover_image']): ?>
                                        <img src="<?php echo APP_URL; ?>/<?php echo $book['cover_image']; ?>" 
                                             alt="Cover" style="width:50px;height:70px;object-fit:cover;border-radius:4px;">
                                    <?php else: ?>
                                        <div style="width:50px;height:70px;background:#f0f0f0;border-radius:4px;display:flex;align-items:center;justify-content:center;color:#999;font-size:12px;">
                                            No Cover
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                    <?php if ($book['subtitle']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($book['subtitle']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($book['author_name'] ?? 'Unknown'); ?></td>
                                <td><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo htmlspecialchars($book['isbn'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo $book['available_count'] ?? 0; ?> / <?php echo $book['total_copies'] ?? 0; ?></span>
                                </td>
                                <td>
                                    <?php echo getStatusBadge($book['status'] ?? 'unknown'); ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo APP_URL; ?>/views/books/view.php?id=<?php echo $book['id']; ?>" 
                                           class="btn btn-outline-info" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (has_role('librarian')): ?>
                                            <a href="<?php echo APP_URL; ?>/views/books/edit.php?id=<?php echo $book['id']; ?>" 
                                               class="btn btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-outline-danger" title="Delete"
                                                    onclick="deleteBook(<?php echo $book['id']; ?>, '<?php echo htmlspecialchars($book['title']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">No books found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo !$pagination['has_previous'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['previous_page']; ?>&<?php echo http_build_query($filters); ?>">
                            Previous
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($filters); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['next_page']; ?>&<?php echo http_build_query($filters); ?>">
                            Next
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
function deleteBook(id, title) {
    Swal.fire({
        title: 'Are you sure?',
        text: `Delete book "${title}"? This action cannot be undone.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: APP_URL + '/api/books/' + id,
                method: 'DELETE',
                data: { _csrf: CSRF_TOKEN },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Deleted!', 'Book has been deleted.', 'success');
                        window.location.reload();
                    } else {
                        Swal.fire('Error!', response.message || 'Delete failed', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error!', 'Failed to delete book.', 'error');
                }
            });
        }
    });
}

$(document).ready(function() {
    $('#booksTable').DataTable({
        pageLength: 25,
        order: [[2, 'asc']],
        columnDefs: [
            { orderable: false, targets: [0, 1, 8] }
        ]
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>