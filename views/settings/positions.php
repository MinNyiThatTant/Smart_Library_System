<?php
/**
 * Positions Management
 */
$page_title = 'Positions';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Position.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to manage positions.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$positionModel = new Position();
$positions = $positionModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-briefcase me-2"></i>Positions Management
    </h1>
    <div>
        <button class="btn btn-primary" onclick="showAddPosition()">
            <i class="fas fa-plus me-2"></i>Add Position
        </button>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Settings
        </a>
    </div>
</div>

<!-- Positions Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Positions List</h6>
        <span class="badge bg-primary" id="positionsCount"><?php echo count($positions); ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="positionsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>For Role</th>
                        <th>Description</th>
                        <th>Sort Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($positions)): ?>
                        <?php foreach ($positions as $pos): ?>
                            <tr>
                                <td><?php echo $pos['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($pos['name']); ?></strong></td>
                                <td>
                                    <span class="badge bg-<?php echo $pos['for_role'] === 'teacher' ? 'info' : ($pos['for_role'] === 'staff' ? 'secondary' : 'primary'); ?>">
                                        <?php echo ucfirst($pos['for_role']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($pos['description'] ?? '-'); ?></td>
                                <td><?php echo $pos['sort_order']; ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary edit-position"
                                            data-id="<?php echo $pos['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($pos['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($pos['description'] ?? ''); ?>"
                                            data-for-role="<?php echo $pos['for_role']; ?>"
                                            data-sort-order="<?php echo $pos['sort_order']; ?>"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-position"
                                            data-id="<?php echo $pos['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($pos['name']); ?>"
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
                                <i class="fas fa-briefcase fa-2x d-block mb-2"></i>
                                No positions found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Position Modal -->
<div class="modal fade" id="positionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="positionModalTitle">
                    <i class="fas fa-briefcase me-2"></i>Add Position
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="positionId">
                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="positionName" placeholder="e.g., Lecturer">
                </div>
                <div class="mb-3">
                    <label class="form-label">For Role</label>
                    <select class="form-select" id="positionForRole">
                        <option value="both">Both</option>
                        <option value="teacher">Teacher</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Sort Order</label>
                    <input type="number" class="form-control" id="positionSortOrder" value="0" min="0">
                    <small class="text-muted">Lower number = show first</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" id="positionDescription" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="savePosition()">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#positionsTable').DataTable({
        pageLength: 25,
        order: [[4, 'asc']],
        columnDefs: [{ orderable: false, targets: [5] }],
        language: {
            search: "Search:",
            zeroRecords: "No positions found",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
        }
    });
});

// ✅ Show Add Modal
function showAddPosition() {
    $('#positionId').val('');
    $('#positionName').val('');
    $('#positionDescription').val('');
    $('#positionForRole').val('both');
    $('#positionSortOrder').val('0');
    $('#positionModalTitle').html('<i class="fas fa-briefcase me-2"></i>Add Position');
    $('#positionModal').modal('show');
}

// ✅ Edit
$(document).on('click', '.edit-position', function() {
    $('#positionId').val($(this).data('id'));
    $('#positionName').val($(this).data('name'));
    $('#positionDescription').val($(this).data('description'));
    $('#positionForRole').val($(this).data('for-role'));
    $('#positionSortOrder').val($(this).data('sort-order'));
    $('#positionModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Position');
    $('#positionModal').modal('show');
});

// ✅ Save
function savePosition() {
    const id = $('#positionId').val();
    const name = $('#positionName').val().trim();
    
    if (!name) {
        Swal.fire('Error', 'Please enter position name.', 'error');
        return;
    }
    
    const isEdit = id !== '' && id !== null;
    const formData = new FormData();
    formData.append('name', name);
    formData.append('description', $('#positionDescription').val().trim());
    formData.append('for_role', $('#positionForRole').val());
    formData.append('sort_order', $('#positionSortOrder').val());
    formData.append('csrf_token', CSRF_TOKEN);
    
    if (isEdit) {
        formData.append('_method', 'PUT');
    }
    
    const url = isEdit 
        ? APP_URL + '/api/positions/index.php?id=' + id 
        : APP_URL + '/api/positions/index.php';
    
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
        // ✅ Duplicate error
        Swal.fire({
            icon: 'warning',
            title: 'Already Exists',
            text: response.message,
            confirmButtonText: 'OK'
        });
    }
},
        error: function(xhr) {
            Swal.close();
            let message = 'Failed to save position';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) message = response.message;
            } catch(e) {}
            Swal.fire('Error (' + xhr.status + ')', message, 'error');
        }
    });
}

// ✅ Delete
$(document).on('click', '.delete-position', function() {
    const id = $(this).data('id');
    const name = $(this).data('name');
    
    Swal.fire({
        title: 'Are you sure?',
        html: `Delete position "<strong>${name}</strong>"?`,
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
                url: APP_URL + '/api/positions/index.php?id=' + id,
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
                    let message = 'Failed to delete position';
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