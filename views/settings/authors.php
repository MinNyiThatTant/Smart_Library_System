<?php
/**
 * Authors Management
 */
$page_title = 'Authors';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Author.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to manage authors.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$authorModel = new Author();
$authors = $authorModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-user-edit me-2"></i>Authors Management
    </h1>
    <div>
        <button class="btn btn-primary" onclick="showAddAuthor()">
            <i class="fas fa-plus me-2"></i>Add Author
        </button>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Settings
        </a>
    </div>
</div>

<!-- Authors Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Authors List</h6>
        <span class="badge bg-primary" id="authorsCount"><?php echo count($authors); ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="authorsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Nationality</th>
                        <th>Books</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($authors)): ?>
                        <?php foreach ($authors as $author): ?>
                            <tr>
                                <td><?php echo $author['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($author['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($author['nationality'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $author['book_count'] ?? 0; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($author['email'] ?? '-'); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary edit-author"
                                            data-id="<?php echo $author['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($author['name'], ENT_QUOTES); ?>"
                                            data-biography="<?php echo htmlspecialchars($author['biography'] ?? '', ENT_QUOTES); ?>"
                                            data-nationality="<?php echo htmlspecialchars($author['nationality'] ?? '', ENT_QUOTES); ?>"
                                            data-birth-date="<?php echo $author['birth_date'] ?? ''; ?>"
                                            data-death-date="<?php echo $author['death_date'] ?? ''; ?>"
                                            data-website="<?php echo htmlspecialchars($author['website'] ?? '', ENT_QUOTES); ?>"
                                            data-email="<?php echo htmlspecialchars($author['email'] ?? '', ENT_QUOTES); ?>"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-author"
                                            data-id="<?php echo $author['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($author['name'], ENT_QUOTES); ?>"
                                            data-book-count="<?php echo $author['book_count'] ?? 0; ?>"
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
                                <i class="fas fa-user-edit fa-2x d-block mb-2"></i>
                                No authors found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Author Modal -->
<div class="modal fade" id="authorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="authorModalTitle">
                    <i class="fas fa-user-edit me-2"></i>Add Author
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="authorId">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="authorName" placeholder="e.g., J.R.R. Tolkien">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nationality</label>
                        <input type="text" class="form-control" id="authorNationality" placeholder="e.g., British">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Birth Date</label>
                        <input type="date" class="form-control" id="authorBirthDate">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Death Date</label>
                        <input type="date" class="form-control" id="authorDeathDate">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Website</label>
                        <input type="url" class="form-control" id="authorWebsite" placeholder="https://...">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="authorEmail" placeholder="author@example.com">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Biography</label>
                    <textarea class="form-control" id="authorBiography" rows="3" placeholder="Short biography..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveAuthor()">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#authorsTable').DataTable({
        pageLength: 25,
        order: [[1, 'asc']],
        columnDefs: [{ orderable: false, targets: [5] }],
        language: {
            search: "Search:",
            zeroRecords: "No authors found",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
        }
    });
});

// ✅ Show Add Modal
function showAddAuthor() {
    $('#authorId').val('');
    $('#authorName').val('');
    $('#authorNationality').val('');
    $('#authorBirthDate').val('');
    $('#authorDeathDate').val('');
    $('#authorWebsite').val('');
    $('#authorEmail').val('');
    $('#authorBiography').val('');
    $('#authorModalTitle').html('<i class="fas fa-user-edit me-2"></i>Add Author');
    $('#authorModal').modal('show');
}

// ✅ Edit
$(document).on('click', '.edit-author', function() {
    $('#authorId').val($(this).data('id'));
    $('#authorName').val($(this).data('name'));
    $('#authorNationality').val($(this).data('nationality'));
    $('#authorBirthDate').val($(this).data('birth-date'));
    $('#authorDeathDate').val($(this).data('death-date'));
    $('#authorWebsite').val($(this).data('website'));
    $('#authorEmail').val($(this).data('email'));
    $('#authorBiography').val($(this).data('biography'));
    $('#authorModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Author');
    $('#authorModal').modal('show');
});

// ✅ Save
function saveAuthor() {
    const id = $('#authorId').val();
    const name = $('#authorName').val().trim();
    
    if (!name) {
        Swal.fire('Error', 'Please enter author name.', 'error');
        return;
    }
    
    const isEdit = id !== '' && id !== null;
    const formData = new FormData();
    formData.append('name', name);
    formData.append('nationality', $('#authorNationality').val().trim());
    formData.append('birth_date', $('#authorBirthDate').val());
    formData.append('death_date', $('#authorDeathDate').val());
    formData.append('website', $('#authorWebsite').val().trim());
    formData.append('email', $('#authorEmail').val().trim());
    formData.append('biography', $('#authorBiography').val().trim());
    formData.append('csrf_token', CSRF_TOKEN);
    
    if (isEdit) {
        formData.append('_method', 'PUT');
    }
    
    const url = isEdit 
        ? APP_URL + '/api/authors/index.php?id=' + id 
        : APP_URL + '/api/authors/index.php';
    
    Swal.fire({
        title: isEdit ? 'Updating...' : 'Adding...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });
    
    $.ajax({
        url: url,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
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
                Swal.fire('Error', response.message, 'error');
            }
        },
        error: function(xhr) {
            Swal.close();
            let message = 'Failed to save author';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) message = response.message;
            } catch(e) {}
            Swal.fire('Error (' + xhr.status + ')', message, 'error');
        }
    });
}

// ✅ Delete
$(document).on('click', '.delete-author', function() {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const bookCount = $(this).data('book-count');
    
    let warningText = `Delete author "<strong>${name}</strong>"?`;
    if (bookCount > 0) {
        warningText += `<br><br><span class="text-danger">⚠️ This author has ${bookCount} book(s).</span><br>Books will not be deleted but will become "Unknown Author".`;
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
            const formData = new FormData();
            formData.append('_method', 'DELETE');
            formData.append('csrf_token', CSRF_TOKEN);
            
            $.ajax({
                url: APP_URL + '/api/authors/index.php?id=' + id,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: function(response) {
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
                    let message = 'Failed to delete author';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) message = response.message;
                    } catch(e) {}
                    Swal.fire('Error (' + xhr.status + ')', message, 'error');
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