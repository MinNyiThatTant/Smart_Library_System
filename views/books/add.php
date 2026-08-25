<?php
$page_title = 'Add New Book';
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
require_once __DIR__ . '/../../models/Shelf.php';


// ✅ Only librarians and admins can add books
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to add books.';
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}


require_role('librarian');
ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Add New Book</h1>
    <a href="<?= APP_URL ?>/books/" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Books
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Book Information</h6>
    </div>
    <div class="card-body">
        <form id="bookForm" enctype="multipart/form-data">
            <?= csrf_field() ?>
            
            <div class="row">
                <div class="col-md-8">
                    <!-- Basic Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label required">Title *</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" class="form-control" name="subtitle">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" id="isbn" placeholder="978-3-16-148410-0">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Call Number</label>
                            <input type="text" class="form-control" name="call_number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Edition</label>
                            <input type="text" class="form-control" name="edition">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Language</label>
                            <input type="text" class="form-control" name="language" value="English">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pages</label>
                            <input type="number" class="form-control" name="pages">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publication Year</label>
                            <input type="number" class="form-control" name="publication_year" min="1900" max="<?= date('Y') ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= escape($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Author</label>
                            <select class="form-select" name="author_id">
                                <option value="">Select Author</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?= $author['id'] ?>"><?= escape($author['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Publisher</label>
                            <select class="form-select" name="publisher_id">
                                <option value="">Select Publisher</option>
                                <?php foreach ($publishers as $publisher): ?>
                                    <option value="<?= $publisher['id'] ?>"><?= escape($publisher['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Shelf</label>
                            <select class="form-select" name="shelf_id">
                                <option value="">Select Shelf</option>
                                <?php foreach ($shelves as $shelf): ?>
                                    <option value="<?= $shelf['id'] ?>"><?= escape($shelf['name']) ?> (<?= escape($shelf['location']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Rack Number</label>
                            <input type="text" class="form-control" name="rack_number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total Copies</label>
                            <input type="number" class="form-control" name="total_copies" value="1" min="1" id="totalCopies">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="price" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Keywords</label>
                            <input type="text" class="form-control" name="keywords" placeholder="Comma separated keywords">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_reference" id="isReference">
                                <label class="form-check-label" for="isReference">Reference Book</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_rare" id="isRare">
                                <label class="form-check-label" for="isRare">Rare Book</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <!-- Cover Image -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Cover Image</h6>
                        </div>
                        <div class="card-body text-center">
                            <div id="coverPreview" class="mb-3">
                                <img src="<?= APP_URL ?>/assets/images/no-cover.png" alt="Cover Preview" class="img-fluid" style="max-height: 300px;">
                            </div>
                            <input type="file" class="form-control" name="cover_image" accept="image/*" id="coverImage">
                            <small class="text-muted">Supported: JPG, PNG, GIF (Max 5MB)</small>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <button type="button" class="btn btn-success w-100 mb-2" id="generateISBN">
                                <i class="fas fa-random me-2"></i>Generate ISBN
                            </button>
                            <button type="button" class="btn btn-info w-100" id="generateBarcode">
                                <i class="fas fa-barcode me-2"></i>Generate Barcode
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="text-end">
                <button type="reset" class="btn btn-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Book
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Preview cover image
    $('#coverImage').change(function(e) {
        const reader = new FileReader();
        reader.onload = function(e) {
            $('#coverPreview img').attr('src', e.target.result);
        };
        reader.readAsDataURL(e.target.files[0]);
    });
    
    // Generate ISBN
    $('#generateISBN').click(function() {
        let isbn = '978';
        for (let i = 0; i < 9; i++) {
            isbn += Math.floor(Math.random() * 10);
        }
        let sum = 0;
        for (let i = 0; i < 12; i++) {
            sum += (i % 2 === 0) ? parseInt(isbn[i]) : 3 * parseInt(isbn[i]);
        }
        const checkDigit = (10 - (sum % 10)) % 10;
        isbn += checkDigit;
        $('#isbn').val(isbn);
        Swal.fire({
            icon: 'success',
            title: 'ISBN Generated',
            text: isbn,
            timer: 2000,
            showConfirmButton: false
        });
    });
    
    // Generate Barcode
    $('#generateBarcode').click(function() {
        const barcode = 'BAR' + String(Math.floor(Math.random() * 9999999)).padStart(7, '0');
        // You can add barcode generation logic here
        Swal.fire({
            icon: 'success',
            title: 'Barcode Generated',
            text: barcode,
            timer: 2000,
            showConfirmButton: false
        });
    });
    
    // Form submission
    $('#bookForm').submit(function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        // Show loading
        Swal.fire({
            title: 'Saving...',
            text: 'Please wait while we save the book.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: '<?= APP_URL ?>/api/books',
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
                        title: 'Success!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = '<?= APP_URL ?>/books/';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                let message = 'Failed to save book';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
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