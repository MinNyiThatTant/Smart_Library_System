<?php
/**
 * Books List View - Server-side DataTable
 */
$page_title = 'Books';
$active_page = 'books';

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

require_login();

$userRole = get_user_role();
$isAdmin = is_admin();
$isLibrarian = has_role('librarian');

$bookModel = new Book();
$categoryModel = new Category();
$authorModel = new Author();
$publisherModel = new Publisher();

// download data for filter
$categories = $categoryModel->getAll();
$authors = $authorModel->getAll();
$publishers = $publisherModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-book me-2"></i>Books
    </h1>
    <div>
        <?php if ($isLibrarian || $isAdmin): ?>
            <a href="<?php echo APP_URL; ?>/views/books/add.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add Book
            </a>
            <a href="<?php echo APP_URL; ?>/views/books/import.php" class="btn btn-success">
                <i class="fas fa-file-import me-2"></i>Import
            </a>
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
            
            <!-- Search -->
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search title, ISBN, author..." 
                       value="">
            </div>
            
            <!-- Category -->
            <div class="col-md-2">
                <select class="form-select" name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Author -->
            <div class="col-md-2">
                <select class="form-select" name="author_id">
                    <option value="">All Authors</option>
                    <?php foreach ($authors as $author): ?>
                        <option value="<?php echo $author['id']; ?>">
                            <?php echo htmlspecialchars($author['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Status -->
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="available">Available</option>
                    <option value="borrowed">Borrowed</option>
                    <option value="reserved">Reserved</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="lost">Lost</option>
                </select>
            </div>
            
            <!-- Filter Button -->
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Filter
                </button>
            </div>
            
            <!-- Reset Button -->
            <div class="col-md-1">
                <button type="button" id="resetFilter" class="btn btn-secondary w-100" title="Reset">
                    <i class="fas fa-undo"></i>
                </button>
            </div>
            
        </form>
    </div>
</div>

<!-- Books Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Books List</h6>
        <span class="badge bg-primary" id="booksCount">0</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="booksTable" width="100%">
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
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const isAdmin = <?php echo ($isLibrarian || $isAdmin) ? 'true' : 'false'; ?>;
    
    const columns = [
        {
        data: null,
        orderable: false,
        searchable: false,
        render: function(data, type, row, meta) {
            return meta.row + meta.settings._iDisplayStart + 1;
        }
    },
        { 
            data: 'cover_image', 
            orderable: false,
            searchable: false,
            render: function(data) {
                if (data) {
                    return `<img src="${APP_URL}/${data}" style="width:50px;height:70px;object-fit:cover;border-radius:4px;">`;
                }
                return `<div class="bg-secondary text-white text-center" style="width:50px;height:70px;display:flex;align-items:center;justify-content:center;font-size:10px;border-radius:4px;">No Cover</div>`;
            }
        },
        { 
            data: 'title',
            render: function(data, type, row) {
                let html = `<strong>${escapeHtml(data)}</strong>`;
                if (row.subtitle) html += `<br><small class="text-muted">${escapeHtml(row.subtitle)}</small>`;
                return html;
            }
        },
        { data: 'isbn', defaultContent: '-' },
        { data: 'author_name', defaultContent: 'Unknown' },
        { data: 'category_name', defaultContent: 'Uncategorized' },
        { data: 'total_copies', defaultContent: 0 },
        { 
            data: 'available_copies',
            render: function(data) {
                return `<span class="badge bg-info">${data || 0}</span>`;
            }
        },
        { 
            data: 'status',
            render: function(data) {
                return getStatusBadgeJs(data);
            }
        }
    ];
    
    if (isAdmin) {
        columns.push({
            data: null,
            orderable: false,
            searchable: false,
            render: function(data, type, row) {
                return `
                    <div class="btn-group btn-group-sm">
                        <a href="${APP_URL}/views/books/view.php?id=${row.id}" class="btn btn-outline-info" title="View"><i class="fas fa-eye"></i></a>
                        <a href="${APP_URL}/views/books/edit.php?id=${row.id}" class="btn btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <button class="btn btn-outline-danger delete-book" data-id="${row.id}" data-title="${escapeHtml(row.title)}" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                `;
            }
        });
    }
    
    const table = $('#booksTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: APP_URL + '/api/books/datatable.php',
            type: 'GET',
            data: function(d) {
                d.search_filter = $('input[name="search"]').val();
                d.category_id = $('select[name="category_id"]').val();
                d.author_id = $('select[name="author_id"]').val();
                d.status = $('select[name="status"]').val();
            },
            dataSrc: function(json) {
                $('#booksCount').text(json.recordsFiltered || 0);
                return json.data;
            },
            error: function(xhr) {
                console.error('DataTable AJAX Error:', xhr.responseText);
            }
        },
        columns: columns,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[2, 'asc']],
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries found",
            infoFiltered: "(filtered from _MAX_ total entries)",
            zeroRecords: "No matching records found",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
        }
    });
    
    // Filter form submit
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
    
    // Reset button
    $('#resetFilter').on('click', function(e) {
        e.preventDefault();
        $('#filterForm')[0].reset();
        table.search('').draw();
        table.ajax.reload();
    });
    
    // Delete book (delegated event)
    $(document).on('click', '.delete-book', function() {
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
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({ 
                                icon: 'success', 
                                title: 'Deleted!', 
                                text: response.message, 
                                timer: 1500, 
                                showConfirmButton: false 
                            }).then(() => table.ajax.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error!', text: response.message });
                        }
                    },
                    error: function() {
                        Swal.fire({ icon: 'error', title: 'Error!', text: 'Failed to delete book' });
                    }
                });
            }
        });
    });
    
    // Helper functions
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function getStatusBadgeJs(status) {
        const badges = {
            'available': '<span class="badge bg-success">Available</span>',
            'borrowed': '<span class="badge bg-warning">Borrowed</span>',
            'reserved': '<span class="badge bg-info">Reserved</span>',
            'maintenance': '<span class="badge bg-secondary">Maintenance</span>',
            'lost': '<span class="badge bg-danger">Lost</span>'
        };
        return badges[status] || `<span class="badge bg-secondary">${status}</span>`;
    }
});


function exportBooks() {
    const params = new URLSearchParams({
        search: $('input[name="search"]').val() || '',
        category_id: $('select[name="category_id"]').val() || '',
        author_id: $('select[name="author_id"]').val() || '',
        status: $('select[name="status"]').val() || ''
    });

    // Backend export endpoint (or) redirect / download trigger 
    window.location.href = `${APP_URL}/api/books/export.php?${params.toString()}`;
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>