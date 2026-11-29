<?php

/**
 * Shelves Management
 */
$page_title = 'Shelves';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Shelf.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to manage shelves.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$shelfModel = new Shelf();
$shelves = $shelfModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-layer-group me-2"></i>Shelves Management
    </h1>
    <div>
        <button class="btn btn-primary" onclick="showAddShelf()">
            <i class="fas fa-plus me-2"></i>Add Shelf
        </button>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Settings
        </a>
    </div>
</div>

<!-- Shelves Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Shelves List</h6>
        <span class="badge bg-primary" id="shelvesCount"><?php echo count($shelves); ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="shelvesTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Rack</th>
                        <th>Capacity</th>
                        <th>Books</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($shelves)): ?>
                        <?php foreach ($shelves as $shelf): ?>
                            <tr>
                                <td><?php echo $shelf['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($shelf['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($shelf['location'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($shelf['rack_number'] ?? '-'); ?></td>
                                <td><?php echo $shelf['capacity'] ?? 0; ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $shelf['book_count'] ?? 0; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary edit-shelf"
                                            data-id="<?php echo $shelf['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($shelf['name'], ENT_QUOTES); ?>"
                                            data-location="<?php echo htmlspecialchars($shelf['location'] ?? '', ENT_QUOTES); ?>"
                                            data-rack-number="<?php echo htmlspecialchars($shelf['rack_number'] ?? '', ENT_QUOTES); ?>"
                                            data-capacity="<?php echo $shelf['capacity'] ?? 100; ?>"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-shelf"
                                            data-id="<?php echo $shelf['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($shelf['name'], ENT_QUOTES); ?>"
                                            data-book-count="<?php echo $shelf['book_count'] ?? 0; ?>"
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
                                <i class="fas fa-layer-group fa-2x d-block mb-2"></i>
                                No shelves found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Shelf Modal -->
<div class="modal fade" id="shelfModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shelfModalTitle">
                    <i class="fas fa-layer-group me-2"></i>Add Shelf
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="shelfId">

                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="shelfName" placeholder="e.g., Fiction A">
                </div>

                <div class="mb-3">
                    <label class="form-label">Location</label>
                    <input type="text" class="form-control" id="shelfLocation" placeholder="e.g., Floor 1 - Section A">
                </div>

                <div class="mb-3">
                    <label class="form-label">Capacity</label>
                    <input type="number" class="form-control" id="shelfCapacity" value="0" min="0">
                    <small class="text-muted">Maximum books this shelf can hold</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Rack Number</label>
                    <input type="text" class="form-control" id="shelfRackNumber"
                        placeholder="e.g., A-01">
                    <small class="text-muted">Physical rack identifier</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveShelf()">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#shelvesTable').DataTable({
            pageLength: 25,
            order: [
                [1, 'asc']
            ],
            columnDefs: [{
                orderable: false,
                targets: [5]
            }],
            language: {
                search: "Search:",
                zeroRecords: "No shelves found",
                processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
            }
        });
    });

    function showAddShelf() {
        $('#shelfId').val('');
        $('#shelfName').val('');
        $('#shelfLocation').val('');
        $('#shelfCapacity').val('0');
        $('#shelfRackNumber').val('');
        $('#shelfModalTitle').html('<i class="fas fa-layer-group me-2"></i>Add Shelf');
        $('#shelfModal').modal('show');
    }

    $(document).on('click', '.edit-shelf', function() {
        $('#shelfId').val($(this).data('id'));
        $('#shelfName').val($(this).data('name'));
        $('#shelfLocation').val($(this).data('location'));
        $('#shelfCapacity').val($(this).data('capacity'));
        $('#shelfRackNumber').val($(this).data('rack-number'));
        $('#shelfModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Shelf');
        $('#shelfModal').modal('show');
    });

    function saveShelf() {
        const id = $('#shelfId').val();
        const name = $('#shelfName').val().trim();

        if (!name) {
            Swal.fire('Error', 'Please enter shelf name.', 'error');
            return;
        }

        const isEdit = id !== '' && id !== null;
        const formData = new FormData();
        formData.append('name', name);
        formData.append('location', $('#shelfLocation').val().trim());
        formData.append('capacity', $('#shelfCapacity').val());
        formData.append('rack_number', $('#shelfRackNumber').val().trim());
        formData.append('csrf_token', CSRF_TOKEN);

        if (isEdit) formData.append('_method', 'PUT');

        const url = isEdit ?
            APP_URL + '/api/shelves/index.php?id=' + id :
            APP_URL + '/api/shelves/index.php';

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
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.close();
                let message = 'Failed to save shelf';
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) message = response.message;
                } catch (e) {}
                Swal.fire('Error (' + xhr.status + ')', message, 'error');
            }
        });
    }

    $(document).on('click', '.delete-shelf', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const bookCount = $(this).data('book-count');

        let warningText = `Delete shelf "<strong>${name}</strong>"?`;
        if (bookCount > 0) {
            warningText += `<br><br><span class="text-danger">⚠️ This shelf has ${bookCount} book(s).</span><br>Books will not be deleted but will become "No Shelf".`;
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
                    url: APP_URL + '/api/shelves/index.php?id=' + id,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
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
                        let message = 'Failed to delete shelf';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) message = response.message;
                        } catch (e) {}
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