<?php
/**
 * Publishers Management
 */
$page_title = 'Publishers';
$active_page = 'settings';

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Publisher.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to manage publishers.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$publisherModel = new Publisher();
$publishers = $publisherModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-building me-2"></i>Publishers Management
    </h1>
    <div>
        <button class="btn btn-primary" onclick="showAddPublisher()">
            <i class="fas fa-plus me-2"></i>Add Publisher
        </button>
        <a href="<?php echo APP_URL; ?>/views/settings/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Settings
        </a>
    </div>
</div>

<!-- Publishers Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Publishers List</h6>
        <span class="badge bg-primary" id="publishersCount"><?php echo count($publishers); ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="publishersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Books</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($publishers)): ?>
                        <?php foreach ($publishers as $publisher): ?>
                            <tr>
                                <td><?php echo $publisher['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($publisher['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($publisher['contact_person'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($publisher['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($publisher['email'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $publisher['book_count'] ?? 0; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary edit-publisher"
                                            data-id="<?php echo $publisher['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($publisher['name'], ENT_QUOTES); ?>"
                                            data-address="<?php echo htmlspecialchars($publisher['address'] ?? '', ENT_QUOTES); ?>"
                                            data-phone="<?php echo htmlspecialchars($publisher['phone'] ?? '', ENT_QUOTES); ?>"
                                            data-email="<?php echo htmlspecialchars($publisher['email'] ?? '', ENT_QUOTES); ?>"
                                            data-website="<?php echo htmlspecialchars($publisher['website'] ?? '', ENT_QUOTES); ?>"
                                            data-contact-person="<?php echo htmlspecialchars($publisher['contact_person'] ?? '', ENT_QUOTES); ?>"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-publisher"
                                            data-id="<?php echo $publisher['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($publisher['name'], ENT_QUOTES); ?>"
                                            data-book-count="<?php echo $publisher['book_count'] ?? 0; ?>"
                                            title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-building fa-2x d-block mb-2"></i>
                                No publishers found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Publisher Modal -->
<div class="modal fade" id="publisherModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="publisherModalTitle">
                    <i class="fas fa-building me-2"></i>Add Publisher
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="publisherId">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="publisherName" placeholder="e.g., Penguin Random House">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Person</label>
                        <input type="text" class="form-control" id="publisherContactPerson" placeholder="e.g., John Doe">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-control" id="publisherPhone" placeholder="+1 234 567 890">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="publisherEmail" placeholder="info@publisher.com">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Website</label>
                    <input type="url" class="form-control" id="publisherWebsite" placeholder="https://...">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" id="publisherAddress" rows="2" placeholder="Full address..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="savePublisher()">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#publishersTable').DataTable({
        pageLength: 25,
        order: [[1, 'asc']],
        columnDefs: [{ orderable: false, targets: [6] }],
        language: {
            search: "Search:",
            zeroRecords: "No publishers found",
            processing: '<i class="fas fa-spinner fa-spin fa-2x"></i>'
        }
    });
});

function showAddPublisher() {
    $('#publisherId').val('');
    $('#publisherName').val('');
    $('#publisherContactPerson').val('');
    $('#publisherPhone').val('');
    $('#publisherEmail').val('');
    $('#publisherWebsite').val('');
    $('#publisherAddress').val('');
    $('#publisherModalTitle').html('<i class="fas fa-building me-2"></i>Add Publisher');
    $('#publisherModal').modal('show');
}

$(document).on('click', '.edit-publisher', function() {
    $('#publisherId').val($(this).data('id'));
    $('#publisherName').val($(this).data('name'));
    $('#publisherContactPerson').val($(this).data('contact-person'));
    $('#publisherPhone').val($(this).data('phone'));
    $('#publisherEmail').val($(this).data('email'));
    $('#publisherWebsite').val($(this).data('website'));
    $('#publisherAddress').val($(this).data('address'));
    $('#publisherModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Publisher');
    $('#publisherModal').modal('show');
});

function savePublisher() {
    const id = $('#publisherId').val();
    const name = $('#publisherName').val().trim();
    
    if (!name) {
        Swal.fire('Error', 'Please enter publisher name.', 'error');
        return;
    }
    
    const isEdit = id !== '' && id !== null;
    const formData = new FormData();
    formData.append('name', name);
    formData.append('contact_person', $('#publisherContactPerson').val().trim());
    formData.append('phone', $('#publisherPhone').val().trim());
    formData.append('email', $('#publisherEmail').val().trim());
    formData.append('website', $('#publisherWebsite').val().trim());
    formData.append('address', $('#publisherAddress').val().trim());
    formData.append('csrf_token', CSRF_TOKEN);
    
    if (isEdit) formData.append('_method', 'PUT');
    
    const url = isEdit 
        ? APP_URL + '/api/publishers/index.php?id=' + id 
        : APP_URL + '/api/publishers/index.php';
    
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
            let message = 'Failed to save publisher';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) message = response.message;
            } catch(e) {}
            Swal.fire('Error (' + xhr.status + ')', message, 'error');
        }
    });
}

$(document).on('click', '.delete-publisher', function() {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const bookCount = $(this).data('book-count');
    
    let warningText = `Delete publisher "<strong>${name}</strong>"?`;
    if (bookCount > 0) {
        warningText += `<br><br><span class="text-danger">⚠️ This publisher has ${bookCount} book(s).</span><br>Books will not be deleted but will become "Unknown Publisher".`;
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
                url: APP_URL + '/api/publishers/index.php?id=' + id,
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
                    let message = 'Failed to delete publisher';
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