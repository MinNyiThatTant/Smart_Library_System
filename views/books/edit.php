<?php
$page_title = 'Edit Book';
$active_page = 'books';
require_once __DIR__ . '/../includes/auth.php';
require_role('librarian');

// Get book data
$bookId = $_GET['id'] ?? 0;
if (!$bookId) {
    header('Location: ' . APP_URL . '/books/');
    exit;
}

$bookModel = new Book();
$book = $bookModel->getById($bookId);
if (!$book) {
    $_SESSION['flash_error'] = 'Book not found';
    header('Location: ' . APP_URL . '/books/');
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
    <h1 class="h3 mb-0 text-gray-800">Edit Book: <?= escape($book['title']) ?></h1>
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
            <input type="hidden" name="id" value="<?= $book['id'] ?>">
            
            <div class="row">
                <div class="col-md-8">
                    <!-- Basic Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label required">Title *</label>
                            <input type="text" class="form-control" name="title" value="<?= escape($book['title']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" class="form-control" name="subtitle" value="<?= escape($book['subtitle']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" value="<?= escape($book['isbn']) ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Call Number</label>
                            <input type="text" class="form-control" name="call_number" value="<?= escape($book['call_number']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Edition</label>
                            <input type="text" class="form-control" name="edition" value="<?= escape($book['edition']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Volume</label>
                            <input type="text" class="form-control" name="volume" value="<?= escape($book['volume']) ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Language</label>
                            <input type="text" class="form-control" name="language" value="<?= escape($book['language']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pages</label>
                            <input type="number" class="form-control" name="pages" value="<?= $book['pages'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publication Year</label>
                            <input type="number" class="form-control" name="publication_year" value="<?= $book['publication_year'] ?>" min="1900" max="<?= date('Y') ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>" <?= $category['id'] == $book['category_id'] ? 'selected' : '' ?>>
                                        <?= escape($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Author</label>
                            <select class="form-select" name="author_id">
                                <option value="">Select Author</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?= $author['id'] ?>" <?= $author['id'] == $book['author_id'] ? 'selected' : '' ?>>
                                        <?= escape($author['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publisher</label>
                            <select class="form-select" name="publisher_id">
                                <option value="">Select Publisher</option>
                                <?php foreach ($publishers as $publisher): ?>
                                    <option value="<?= $publisher['id'] ?>" <?= $publisher['id'] == $book['publisher_id'] ? 'selected' : '' ?>>
                                        <?= escape($publisher['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Shelf</label>
                            <select class="form-select" name="shelf_id">
                                <option value="">Select Shelf</option>
                                <?php foreach ($shelves as $shelf): ?>
                                    <option value="<?= $shelf['id'] ?>" <?= $shelf['id'] == $book['shelf_id'] ? 'selected' : '' ?>>
                                        <?= escape($shelf['name']) ?> (<?= escape($shelf['location']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rack Number</label>
                            <input type="text" class="form-control" name="rack_number" value="<?= escape($book['rack_number']) ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Total Copies</label>
                            <input type="number" class="form-control" name="total_copies" value="<?= $book['total_copies'] ?>" min="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="available" <?= $book['status'] == 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="borrowed" <?= $book['status'] == 'borrowed' ? 'selected' : '' ?>>Borrowed</option>
                                <option value="reserved" <?= $book['status'] == 'reserved' ? 'selected' : '' ?>>Reserved</option>
                                <option value="maintenance" <?= $book['status'] == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                <option value="lost" <?= $book['status'] == 'lost' ? 'selected' : '' ?>>Lost</option>
                                <option value="damaged" <?= $book['status'] == 'damaged' ? 'selected' : '' ?>>Damaged</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="price" step="0.01" value="<?= $book['price'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date" value="<?= $book['purchase_date'] ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Keywords</label>
                            <input type="text" class="form-control" name="keywords" value="<?= escape($book['keywords']) ?>" placeholder="Comma separated keywords">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_reference" id="isReference" <?= $book['is_reference'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="isReference">Reference Book</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_rare" id="isRare" <?= $book['is_rare'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="isRare">Rare Book</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4"><?= escape($book['description']) ?></textarea>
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
                                <?php if ($book['cover_image']): ?>
                                    <img src="<?= APP_URL ?>/<?= $book['cover_image'] ?>" alt="Cover" class="img-fluid" style="max-height: 300px;">
                                <?php else: ?>
                                    <img src="<?= APP_URL ?>/assets/images/no-cover.png" alt="No Cover" class="img-fluid" style="max-height: 300px;">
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
                            <p><strong>Barcode:</strong> <?= escape($book['barcode']) ?></p>
                            <p><strong>Accession Number:</strong> <?= escape($book['accession_number']) ?></p>
                            <p><strong>Created:</strong> <?= formatDateTime($book['created_at']) ?></p>
                            <p><strong>Last Updated:</strong> <?= formatDateTime($book['updated_at']) ?></p>
                            <p><strong>Views:</strong> <?= number_format($book['views_count']) ?></p>
                            <p><strong>Borrow Count:</strong> <?= number_format($book['borrow_count']) ?></p>
                            <p><strong>Rating:</strong> <?= number_format($book['rating_avg'], 2) ?> / 5</p>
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
                    url: '<?= APP_URL ?>/api/books/<?= $book['id'] ?>',
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire(
                                'Deleted!',
                                response.message,
                                'success'
                            ).then(() => {
                                window.location.href = '<?= APP_URL ?>/books/';
                            });
                        } else {
                            Swal.fire(
                                'Error!',
                                response.message,
                                'error'
                            );
                        }
                    },
                    error: function() {
                        Swal.fire(
                            'Error!',
                            'Failed to delete book',
                            'error'
                        );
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
            url: '<?= APP_URL ?>/api/books/<?= $book['id'] ?>',
            method: 'PUT',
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