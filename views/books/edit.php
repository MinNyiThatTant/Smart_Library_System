<?php
$page_title = 'Edit Book';
$active_page = 'books';

// ✅ Add required includes
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ✅ Include models
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../models/Author.php';
require_once __DIR__ . '/../../models/Publisher.php';

// ✅ Check permission
require_login();
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to edit books.';
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

$bookId = $_GET['id'] ?? 0;
if (!$bookId) {
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

$bookModel = new Book();
$book = $bookModel->getById($bookId);
if (!$book) {
    $_SESSION['flash_error'] = 'Book not found';
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

$categoryModel = new Category();
$authorModel = new Author();
$publisherModel = new Publisher();

$categories = $categoryModel->getAll();
$authors = $authorModel->getAll();
$publishers = $publisherModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Edit Book: <?php echo htmlspecialchars($book['title'] ?? ''); ?></h1>
    <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Books
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Book Information</h6>
    </div>
    <div class="card-body">
        <form id="bookForm" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo $book['id']; ?>">
            
            <div class="row">
                <div class="col-md-8">
                    <!-- Basic Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label required">Title *</label>
                            <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($book['title'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" class="form-control" name="subtitle" value="<?php echo htmlspecialchars($book['subtitle'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" value="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Call Number</label>
                            <input type="text" class="form-control" name="call_number" value="<?php echo htmlspecialchars($book['call_number'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Edition</label>
                            <input type="text" class="form-control" name="edition" value="<?php echo htmlspecialchars($book['edition'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Volume</label>
                            <input type="text" class="form-control" name="volume" value="<?php echo htmlspecialchars($book['volume'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Language</label>
                            <input type="text" class="form-control" name="language" value="<?php echo htmlspecialchars($book['language'] ?? 'English'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pages</label>
                            <input type="number" class="form-control" name="pages" value="<?php echo $book['pages'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publication Year</label>
                            <input type="number" class="form-control" name="publication_year" value="<?php echo $book['publication_year'] ?? ''; ?>" min="1900" max="<?php echo date('Y'); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo ($category['id'] == ($book['category_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Author</label>
                            <select class="form-select" name="author_id">
                                <option value="">Select Author</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?php echo $author['id']; ?>" <?php echo ($author['id'] == ($book['author_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($author['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publisher</label>
                            <select class="form-select" name="publisher_id">
                                <option value="">Select Publisher</option>
                                <?php foreach ($publishers as $publisher): ?>
                                    <option value="<?php echo $publisher['id']; ?>" <?php echo ($publisher['id'] == ($book['publisher_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($publisher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Rack Number</label>
                            <input type="text" class="form-control" name="rack_number" value="<?php echo htmlspecialchars($book['rack_number'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total Copies</label>
                            <input type="number" class="form-control" name="total_copies" value="<?php echo $book['total_copies'] ?? 1; ?>" min="1">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="price" step="0.01" value="<?php echo $book['price'] ?? ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date" value="<?php echo $book['purchase_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Keywords</label>
                            <input type="text" class="form-control" name="keywords" value="<?php echo htmlspecialchars($book['keywords'] ?? ''); ?>" placeholder="Comma separated keywords">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_reference" id="isReference" <?php echo ($book['is_reference'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="isReference">Reference Book</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_rare" id="isRare" <?php echo ($book['is_rare'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="isRare">Rare Book</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4"><?php echo htmlspecialchars($book['description'] ?? ''); ?></textarea>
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
                                <?php if (!empty($book['cover_image'])): ?>
                                    <img src="<?php echo APP_URL; ?>/<?php echo $book['cover_image']; ?>" alt="Cover" class="img-fluid" style="max-height: 300px;">
                                <?php else: ?>
                                    <img src="<?php echo APP_URL; ?>/assets/images/no-cover.png" alt="No Cover" class="img-fluid" style="max-height: 300px;">
                                <?php endif; ?>
                            </div>
                            <input type="file" class="form-control" name="cover_image" accept="image/*" id="coverImage">
                            <small class="text-muted">Leave empty to keep current image</small>
                        </div>
                    </div>
                    
                    <!-- Book Info -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Book Information</h6>
                        </div>
                        <div class="card-body">
                            <p><strong>Barcode:</strong> <?php echo htmlspecialchars($book['barcode'] ?? ''); ?></p>
                            <p><strong>Accession Number:</strong> <?php echo htmlspecialchars($book['accession_number'] ?? 'N/A'); ?></p>
                            <p><strong>Created:</strong> <?php echo !empty($book['created_at']) ? formatDateTime($book['created_at']) : 'N/A'; ?></p>
                            <p><strong>Last Updated:</strong> <?php echo !empty($book['updated_at']) ? formatDateTime($book['updated_at']) : 'N/A'; ?></p>
                            <p><strong>Views:</strong> <?php echo number_format($book['views_count'] ?? 0); ?></p>
                            <p><strong>Borrow Count:</strong> <?php echo number_format($book['borrow_count'] ?? 0); ?></p>
                            <p><strong>Rating:</strong> <?php echo number_format($book['rating_avg'] ?? 0, 2); ?> / 5</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="text-end">
                <button type="button" class="btn btn-danger me-2" id="deleteBook">
                    <i class="fas fa-trash me-2"></i>Delete
                </button>
                <button type="reset" class="btn btn-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Book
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
    
    // Delete book
    $('#deleteBook').click(function() {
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
                    url: APP_URL + '/api/books/<?php echo $book['id']; ?>',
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
                                window.location.href = APP_URL + '/views/books/index.php';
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
    
    // Form submission
    $('#bookForm').submit(function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        Swal.fire({
            title: 'Updating...',
            text: 'Please wait while we update the book.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: APP_URL + '/api/books/<?php echo $book['id']; ?>',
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
                        window.location.href = APP_URL + '/views/books/index.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to update book'
                    });
                }
            },
            error: function(xhr) {
                let message = 'Failed to update book';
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