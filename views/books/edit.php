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
require_once __DIR__ . '/../../models/Shelf.php';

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
$shelfModel = new Shelf();

$categories = $categoryModel->getAll();
$authors = $authorModel->getAll();
$publishers = $publisherModel->getAll();
$shelves = $shelfModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-edit me-2"></i>Edit Book: <?php echo htmlspecialchars($book['title'] ?? ''); ?>
    </h1>
    <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Books
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-book me-2"></i>Book Information
        </h6>
    </div>
    <div class="card-body">
        <!-- ✅ FORM - Use POST with _method=PUT -->
        <form id="bookForm" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="id" value="<?php echo $book['id']; ?>">
            
            <div class="row">
                <div class="col-md-8">
                    <!-- Basic Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label required fw-bold">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" 
                                   value="<?php echo htmlspecialchars($book['title'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" class="form-control" name="subtitle" 
                                   value="<?php echo htmlspecialchars($book['subtitle'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" 
                                   value="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Call Number</label>
                            <input type="text" class="form-control" name="call_number" 
                                   value="<?php echo htmlspecialchars($book['call_number'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Edition</label>
                            <input type="text" class="form-control" name="edition" 
                                   value="<?php echo htmlspecialchars($book['edition'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Volume</label>
                            <input type="text" class="form-control" name="volume" 
                                   value="<?php echo htmlspecialchars($book['volume'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Language</label>
                            <select class="form-select" name="language">
                                <option value="English" <?php echo ($book['language'] ?? 'English') == 'English' ? 'selected' : ''; ?>>English</option>
                                <option value="Myanmar" <?php echo ($book['language'] ?? '') == 'Myanmar' ? 'selected' : ''; ?>>Myanmar</option>
                                <option value="Burmese" <?php echo ($book['language'] ?? '') == 'Burmese' ? 'selected' : ''; ?>>Burmese</option>
                                <option value="French" <?php echo ($book['language'] ?? '') == 'French' ? 'selected' : ''; ?>>French</option>
                                <option value="Spanish" <?php echo ($book['language'] ?? '') == 'Spanish' ? 'selected' : ''; ?>>Spanish</option>
                                <option value="German" <?php echo ($book['language'] ?? '') == 'German' ? 'selected' : ''; ?>>German</option>
                                <option value="Chinese" <?php echo ($book['language'] ?? '') == 'Chinese' ? 'selected' : ''; ?>>Chinese</option>
                                <option value="Japanese" <?php echo ($book['language'] ?? '') == 'Japanese' ? 'selected' : ''; ?>>Japanese</option>
                                <option value="Korean" <?php echo ($book['language'] ?? '') == 'Korean' ? 'selected' : ''; ?>>Korean</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pages</label>
                            <input type="number" class="form-control" name="pages" 
                                   value="<?php echo $book['pages'] ?? ''; ?>" min="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publication Year</label>
                            <input type="number" class="form-control" name="publication_year" 
                                   value="<?php echo $book['publication_year'] ?? ''; ?>" 
                                   min="1000" max="<?php echo date('Y'); ?>">
                        </div>
                    </div>
                    
                    <!-- Category, Author, Publisher -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($category['id'] == ($book['category_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Author <span class="text-danger">*</span></label>
                            <select class="form-select" name="author_id" required>
                                <option value="">-- Select Author --</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?php echo $author['id']; ?>" 
                                        <?php echo ($author['id'] == ($book['author_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($author['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publisher</label>
                            <select class="form-select" name="publisher_id">
                                <option value="">-- Select Publisher --</option>
                                <?php foreach ($publishers as $publisher): ?>
                                    <option value="<?php echo $publisher['id']; ?>" 
                                        <?php echo ($publisher['id'] == ($book['publisher_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($publisher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Shelf</label>
                            <select class="form-select" name="shelf_id">
                                <option value="">-- Select Shelf --</option>
                                <?php foreach ($shelves as $shelf): ?>
                                    <option value="<?php echo $shelf['id']; ?>" 
                                        <?php echo ($shelf['id'] == ($book['shelf_id'] ?? '')) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($shelf['name']); ?>
                                        (<?php echo htmlspecialchars($shelf['location'] ?? 'N/A'); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Rack Number</label>
                            <input type="text" class="form-control" name="rack_number" 
                                   value="<?php echo htmlspecialchars($book['rack_number'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Total Copies</label>
                            <input type="number" class="form-control" name="total_copies" 
                                   value="<?php echo $book['total_copies'] ?? 1; ?>" min="1">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Price (MMK)</label>
                            <div class="input-group">
                                <span class="input-group-text">ကျပ်</span>
                                <input type="number" class="form-control" name="price" step="0.01" 
                                       value="<?php echo $book['price'] ?? ''; ?>" min="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date" 
                                   value="<?php echo $book['purchase_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Keywords</label>
                            <input type="text" class="form-control" name="keywords" 
                                   value="<?php echo htmlspecialchars($book['keywords'] ?? ''); ?>" 
                                   placeholder="Comma separated keywords">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_reference" id="isReference" 
                                    <?php echo ($book['is_reference'] ?? 0) ? 'checked' : ''; ?> value="1">
                                <label class="form-check-label" for="isReference">
                                    <i class="fas fa-bookmark me-1"></i> Reference Book
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_rare" id="isRare" 
                                    <?php echo ($book['is_rare'] ?? 0) ? 'checked' : ''; ?> value="1">
                                <label class="form-check-label" for="isRare">
                                    <i class="fas fa-star me-1"></i> Rare Book
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4"><?php echo htmlspecialchars($book['description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="2"><?php echo htmlspecialchars($book['notes'] ?? ''); ?></textarea>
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
                                    <img src="<?php echo APP_URL; ?>/<?php echo $book['cover_image']; ?>" 
                                         alt="Cover" class="img-fluid" style="max-height: 300px; border-radius: 8px; border: 1px solid #ddd;">
                                <?php else: ?>
                                    <img src="<?php echo APP_URL; ?>/assets/images/no-cover.png" 
                                         alt="No Cover" class="img-fluid" style="max-height: 300px; border-radius: 8px; border: 1px solid #ddd;">
                                <?php endif; ?>
                            </div>
                            <input type="file" class="form-control" name="cover_image" accept="image/*" id="coverImage">
                            <small class="text-muted">Leave empty to keep current image</small>
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Book Status</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="available" <?php echo ($book['status'] ?? '') == 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="borrowed" <?php echo ($book['status'] ?? '') == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                                    <option value="reserved" <?php echo ($book['status'] ?? '') == 'reserved' ? 'selected' : ''; ?>>Reserved</option>
                                    <option value="maintenance" <?php echo ($book['status'] ?? '') == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    <option value="lost" <?php echo ($book['status'] ?? '') == 'lost' ? 'selected' : ''; ?>>Lost</option>
                                    <option value="damaged" <?php echo ($book['status'] ?? '') == 'damaged' ? 'selected' : ''; ?>>Damaged</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Condition Rating</label>
                                <select class="form-select" name="condition_rating">
                                    <option value="5" <?php echo ($book['condition_rating'] ?? 5) == 5 ? 'selected' : ''; ?>>Excellent</option>
                                    <option value="4" <?php echo ($book['condition_rating'] ?? 5) == 4 ? 'selected' : ''; ?>>Good</option>
                                    <option value="3" <?php echo ($book['condition_rating'] ?? 5) == 3 ? 'selected' : ''; ?>>Fair</option>
                                    <option value="2" <?php echo ($book['condition_rating'] ?? 5) == 2 ? 'selected' : ''; ?>>Poor</option>
                                    <option value="1" <?php echo ($book['condition_rating'] ?? 5) == 1 ? 'selected' : ''; ?>>Damaged</option>
                                </select>
                            </div>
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
                            <p><strong>Created:</strong> <?php echo !empty($book['created_at']) ? date('d M Y H:i', strtotime($book['created_at'])) : 'N/A'; ?></p>
                            <p><strong>Last Updated:</strong> <?php echo !empty($book['updated_at']) ? date('d M Y H:i', strtotime($book['updated_at'])) : 'N/A'; ?></p>
                            <p><strong>Views:</strong> <?php echo number_format($book['views_count'] ?? 0); ?></p>
                            <p><strong>Borrow Count:</strong> <?php echo number_format($book['borrow_count'] ?? 0); ?></p>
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
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Update Book
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// ============================================
// ✅ Check APP_URL and CSRF_TOKEN
// ============================================
console.log('✅ APP_URL:', APP_URL);
console.log('✅ CSRF_TOKEN:', CSRF_TOKEN);

$(document).ready(function() {
    // Preview cover image
    $('#coverImage').change(function(e) {
        const reader = new FileReader();
        reader.onload = function(e) {
            $('#coverPreview img').attr('src', e.target.result);
        };
        reader.readAsDataURL(e.target.files[0]);
    });
    
    // ============================================
    // ✅ DELETE BOOK
    // ============================================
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
                    url: APP_URL + '/api/books/index.php?id=<?php echo $book['id']; ?>',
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
    
    // ============================================
    // ✅ FORM SUBMIT - FIXED
    // ============================================
    $('#bookForm').submit(function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        // ✅ Get the book ID
        const bookId = $('input[name="id"]').val();
        
        // ✅ Show loading
        Swal.fire({
            title: 'Updating...',
            text: 'Please wait while we update the book.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        // ✅ Debug - log form data
        console.log('📤 Updating book ID:', bookId);
        for (let [key, value] of formData.entries()) {
            console.log(key + ': ' + value);
        }
        
        $.ajax({
            url: APP_URL + '/api/books/index.php?id=' + bookId,
            method: 'POST',  // ✅ Use POST with _method=PUT
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            success: function(response) {
                console.log('✅ Success:', response);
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
                console.error('❌ Error:', xhr);
                let message = 'Failed to update book';
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) {
                        message = response.message;
                    }
                } catch(e) {
                    console.error('Parse error:', e);
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error (' + xhr.status + ')',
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