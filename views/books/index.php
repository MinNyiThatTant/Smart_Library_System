<?php
/**
 * Books List View
 */
$page_title = 'Books';
$active_page = 'books';

// ✅ Add these includes at the top
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../models/Author.php';
require_once __DIR__ . '/../../models/Publisher.php';

// ✅ Check login
require_login();

// Get user role for permissions
$userRole = get_user_role();
$isAdmin = is_admin();
$isLibrarian = has_role('librarian');

// Get book data
$bookModel = new Book();
$categoryModel = new Category();
$authorModel = new Author();
$publisherModel = new Publisher();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$filters = [
    'search' => $_GET['search'] ?? '',
    'category_id' => $_GET['category_id'] ?? '',
    'author_id' => $_GET['author_id'] ?? '',
    'publisher_id' => $_GET['publisher_id'] ?? '',
    'status' => $_GET['status'] ?? '',
    'year_from' => $_GET['year_from'] ?? '',
    'year_to' => $_GET['year_to'] ?? '',
    'language' => $_GET['language'] ?? ''
];

$books = $bookModel->getAll($limit, $offset, $filters);
$total = $bookModel->getCount($filters);
$pagination = paginate($total, $page, $limit);
$categories = $categoryModel->getAll();
$authors = $authorModel->getAll();
$publishers = $publisherModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-book me-2"></i>Book Management
    </h1>
    <div>
        <?php if ($isLibrarian || $isAdmin): ?>
            <a href="<?php echo APP_URL; ?>/views/books/add.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add Book
            </a>
            <button class="btn btn-success" onclick="window.location.href='<?php echo APP_URL; ?>/views/books/import.php'">
                <i class="fas fa-file-import me-2"></i>Import
            </button>
            <!-- ✅ Export button with onclick -->
            <button class="btn btn-info" onclick="exportBooks()">
                <i class="fas fa-file-export me-2"></i>Export
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Books</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3" id="filterForm">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search books..." 
                       value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="category_id">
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
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="available" <?php echo ($filters['status'] ?? '') == 'available' ? 'selected' : ''; ?>>Available</option>
                    <option value="borrowed" <?php echo ($filters['status'] ?? '') == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                    <option value="reserved" <?php echo ($filters['status'] ?? '') == 'reserved' ? 'selected' : ''; ?>>Reserved</option>
                    <option value="maintenance" <?php echo ($filters['status'] ?? '') == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Filter
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-secondary w-100">
                    <i class="fas fa-undo me-1"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Books Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Books List (<?php echo number_format($total); ?>)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover datatable" id="booksTable">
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
                        <?php if ($isLibrarian || $isAdmin): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($books)): ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td>
                                    <?php if ($book['cover_image']): ?>
                                        <img src="<?php echo APP_URL; ?>/<?php echo $book['cover_image']; ?>" 
                                             alt="Cover" style="width:50px;height:70px;object-fit:cover;border-radius:4px;">
                                    <?php else: ?>
                                        <div class="bg-secondary text-white text-center" 
                                             style="width:50px;height:70px;display:flex;align-items:center;justify-content:center;font-size:10px;border-radius:4px;">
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
                                <td><?php echo htmlspecialchars($book['isbn'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($book['author_name'] ?? 'Unknown'); ?></td>
                                <td><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo $book['total_copies'] ?? 0; ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo $book['available_copies'] ?? 0; ?></span>
                                </td>
                                <td><?php echo getStatusBadge($book['status'] ?? 'unknown'); ?></td>
                                <?php if ($isLibrarian || $isAdmin): ?>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo APP_URL; ?>/views/books/view.php?id=<?php echo $book['id']; ?>" 
                                               class="btn btn-outline-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/views/books/edit.php?id=<?php echo $book['id']; ?>" 
                                               class="btn btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-outline-danger delete-book" 
                                                    data-id="<?php echo $book['id']; ?>" 
                                                    data-title="<?php echo htmlspecialchars($book['title']); ?>"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo ($isLibrarian || $isAdmin) ? '10' : '9'; ?>" class="text-center text-muted">
                                No books found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo !$pagination['has_previous'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=1&<?php echo http_build_query(array_filter($filters)); ?>">First</a>
                    </li>
                    <li class="page-item <?php echo !$pagination['has_previous'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['previous_page']; ?>&<?php echo http_build_query(array_filter($filters)); ?>">Previous</a>
                    </li>
                    <li class="page-item active">
                        <span class="page-link"><?php echo $pagination['current_page']; ?> of <?php echo $pagination['total_pages']; ?></span>
                    </li>
                    <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['next_page']; ?>&<?php echo http_build_query(array_filter($filters)); ?>">Next</a>
                    </li>
                    <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $pagination['last_page']; ?>&<?php echo http_build_query(array_filter($filters)); ?>">Last</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
// ============================================
// ✅ EXPORT BOOKS FUNCTION
// ============================================
function exportBooks() {
    // Get current filters
    const search = $('input[name="search"]').val() || '';
    const category_id = $('select[name="category_id"]').val() || '';
    const status = $('select[name="status"]').val() || '';
    
    Swal.fire({
        title: 'Exporting Books...',
        text: 'Please wait while we prepare your export file.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: APP_URL + '/api/books/export',
        method: 'GET',
        data: {
            search: search,
            category_id: category_id,
            status: status
        },
        headers: {
            'X-CSRF-TOKEN': CSRF_TOKEN
        },
        xhrFields: {
            responseType: 'blob'
        },
        success: function(response, status, xhr) {
            Swal.close();
            
            // Get filename from header
            const disposition = xhr.getResponseHeader('Content-Disposition');
            let filename = 'books_export_' + new Date().toISOString().slice(0,10) + '.csv';
            if (disposition) {
                const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                if (match && match[1]) {
                    filename = match[1].replace(/['"]/g, '');
                }
            }
            
            // Download file
            const link = document.createElement('a');
            link.href = URL.createObjectURL(response);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            Swal.fire({
                icon: 'success',
                title: 'Export Complete!',
                text: 'File downloaded successfully.',
                timer: 2000,
                showConfirmButton: false
            });
        },
        error: function(xhr) {
            Swal.close();
            let message = 'Failed to export books';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                    message = response.message;
                }
            } catch(e) {}
            Swal.fire({
                icon: 'error',
                title: 'Export Failed',
                text: message
            });
        }
    });
}

// ============================================
// ✅ DELETE BOOK
// ============================================
$(document).ready(function() {
    $('.delete-book').click(function() {
        const bookId = $(this).data('id');
        const bookTitle = $(this).data('title');
        
        Swal.fire({
            title: 'Are you sure?',
            text: `Delete book "${bookTitle}"? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: APP_URL + '/api/books/' + bookId,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Delete failed'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Failed to delete book'
                        });
                    }
                });
            }
        });
    });
});

// ============================================
// ✅ DATATABLE INITIALIZATION
// ============================================
$(document).ready(function() {
    if ($.fn.DataTable) {
        $('#booksTable').DataTable({
            pageLength: 25,
            order: [[2, 'asc']],
            columnDefs: [
                { orderable: false, targets: [1, <?php echo ($isLibrarian || $isAdmin) ? '9' : '8'; ?>] }
            ],
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "No entries found",
                infoFiltered: "(filtered from _MAX_ total entries)",
                zeroRecords: "No matching records found"
            }
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>