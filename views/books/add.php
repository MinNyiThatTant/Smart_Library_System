<?php
$page_title = 'Add New Book';
$active_page = 'books';

// ✅ Load required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ✅ Load models
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../models/Author.php';
require_once __DIR__ . '/../../models/Publisher.php';
require_once __DIR__ . '/../../models/Shelf.php';

// ✅ Check login and permission
require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to add books.';
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

// ✅ Get data for dropdowns
$categoryModel = new Category();
$authorModel = new Author();
$publisherModel = new Publisher();
$shelfModel = new Shelf();

$categories = $categoryModel->getAll();
$authors = $authorModel->getAll();
$publishers = $publisherModel->getAll();
$shelves = $shelfModel->getAll();

// ✅ Generate barcode
$barcode = generateBarcode();

ob_start();
?>

<!-- ========================================== -->
<!-- ✅ JsBarcode Library                       -->
<!-- ========================================== -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-plus-circle me-2"></i>Add New Book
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
        <!-- ✅ FORM - method="POST" action="#" -->
        <form id="bookForm" method="POST" action="#" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            
            <div class="row">
                <div class="col-md-8">
                    <!-- Basic Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label required fw-bold">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" id="title" required>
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
                            <label class="form-label">Barcode</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="barcode" id="barcode" 
                                       value="<?php echo $barcode; ?>" readonly>
                                <button class="btn btn-warning" type="button" onclick="generateNewBarcode()">
                                    <i class="fas fa-sync"></i>
                                </button>
                                <button class="btn btn-info" type="button" onclick="printBarcode()">
                                    <i class="fas fa-print"></i>
                                </button>
                            </div>
                            <div class="mt-2 text-center" id="barcodeContainer">
                                <svg id="barcodeImage"></svg>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Call Number</label>
                            <input type="text" class="form-control" name="call_number">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Edition</label>
                            <input type="text" class="form-control" name="edition" placeholder="e.g., 1st, 2nd">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Volume</label>
                            <input type="text" class="form-control" name="volume" placeholder="e.g., Vol. 1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Language</label>
                            <select class="form-select" name="language">
                                <option value="English">English</option>
                                <option value="Myanmar">Myanmar</option>
                                <option value="Burmese">Burmese</option>
                                <option value="French">French</option>
                                <option value="Spanish">Spanish</option>
                                <option value="German">German</option>
                                <option value="Chinese">Chinese</option>
                                <option value="Japanese">Japanese</option>
                                <option value="Korean">Korean</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Pages</label>
                            <input type="number" class="form-control" name="pages" min="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publication Year</label>
                            <input type="number" class="form-control" name="publication_year" min="1000" max="<?php echo date('Y'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Total Copies</label>
                            <input type="number" class="form-control" name="total_copies" value="1" min="1" id="totalCopies">
                        </div>
                    </div>
                    
                    <!-- ✅ Category - Dropdown -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select class="form-select" name="category_id" id="category_id" required>
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-primary" type="button" onclick="showAddCategory()">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Author <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select class="form-select" name="author_id" id="author_id" required>
                                    <option value="">-- Select Author --</option>
                                    <?php foreach ($authors as $author): ?>
                                        <option value="<?php echo $author['id']; ?>">
                                            <?php echo htmlspecialchars($author['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-primary" type="button" onclick="showAddAuthor()">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Publisher</label>
                            <div class="input-group">
                                <select class="form-select" name="publisher_id" id="publisher_id">
                                    <option value="">-- Select Publisher --</option>
                                    <?php foreach ($publishers as $publisher): ?>
                                        <option value="<?php echo $publisher['id']; ?>">
                                            <?php echo htmlspecialchars($publisher['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-primary" type="button" onclick="showAddPublisher()">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Shelf</label>
                            <select class="form-select" name="shelf_id" id="shelf_id">
                                <option value="">-- Select Shelf --</option>
                                <?php foreach ($shelves as $shelf): ?>
                                    <option value="<?php echo $shelf['id']; ?>">
                                        <?php echo htmlspecialchars($shelf['name']); ?> 
                                        (<?php echo htmlspecialchars($shelf['location'] ?? 'N/A'); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Rack Number</label>
                            <input type="text" class="form-control" name="rack_number" placeholder="e.g., A-01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Price (MMK)</label>
                            <div class="input-group">
                                <span class="input-group-text">ကျပ်</span>
                                <input type="number" class="form-control" name="price" id="price" 
                                       placeholder="Enter price in MMK" step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Keywords</label>
                            <input type="text" class="form-control" name="keywords" 
                                   placeholder="fiction, fantasy, adventure">
                            <small class="text-muted">Comma separated keywords</small>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_reference" id="isReference" value="1">
                                <label class="form-check-label" for="isReference">
                                    <i class="fas fa-bookmark me-1"></i> Reference Book
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_rare" id="isRare" value="1">
                                <label class="form-check-label" for="isRare">
                                    <i class="fas fa-star me-1"></i> Rare Book
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4" 
                                      placeholder="Enter book description..."></textarea>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="2" 
                                      placeholder="Any additional notes..."></textarea>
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
                                <img src="<?php echo APP_URL; ?>/assets/images/no-cover.png" 
                                     alt="Cover Preview" class="img-fluid" style="max-height: 250px; border-radius: 8px; border: 1px solid #ddd;">
                            </div>
                            <input type="file" class="form-control" name="cover_image" accept="image/*" id="coverImage">
                            <small class="text-muted">Supported: JPG, PNG, GIF (Max 5MB)</small>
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
                                    <option value="available">Available</option>
                                    <option value="borrowed">Borrowed</option>
                                    <option value="reserved">Reserved</option>
                                    <option value="maintenance">Maintenance</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Condition Rating</label>
                                <select class="form-select" name="condition_rating">
                                    <option value="5">Excellent</option>
                                    <option value="4">Good</option>
                                    <option value="3">Fair</option>
                                    <option value="2">Poor</option>
                                    <option value="1">Damaged</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <button type="button" class="btn btn-success w-100 mb-2" id="generateISBNBtn">
                                <i class="fas fa-random me-2"></i>Generate ISBN
                            </button>
                            <button type="button" class="btn btn-info w-100" onclick="generateNewBarcode()">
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
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Save Book
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Modal: Add New Category                 -->
<!-- ========================================== -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tag me-2"></i>Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Category Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="newCategoryName" placeholder="Enter category name">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" id="newCategoryDesc" rows="2" placeholder="Enter description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveNewCategory()">
                    <i class="fas fa-save me-2"></i>Save Category
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Modal: Add New Author                   -->
<!-- ========================================== -->
<div class="modal fade" id="addAuthorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Author</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Author Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="newAuthorName" placeholder="Enter author name">
                </div>
                <div class="mb-3">
                    <label class="form-label">Biography</label>
                    <textarea class="form-control" id="newAuthorBio" rows="3" placeholder="Enter biography"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nationality</label>
                    <input type="text" class="form-control" id="newAuthorNationality" placeholder="Enter nationality">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveNewAuthor()">
                    <i class="fas fa-save me-2"></i>Save Author
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Modal: Add New Publisher               -->
<!-- ========================================== -->
<div class="modal fade" id="addPublisherModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-building me-2"></i>Add New Publisher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Publisher Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="newPublisherName" placeholder="Enter publisher name">
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" id="newPublisherAddress" rows="2" placeholder="Enter address"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" class="form-control" id="newPublisherPhone" placeholder="Enter phone">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" id="newPublisherEmail" placeholder="Enter email">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveNewPublisher()">
                    <i class="fas fa-save me-2"></i>Save Publisher
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Print Barcode Modal                    -->
<!-- ========================================== -->
<div class="modal fade" id="barcodePrintModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-barcode me-2"></i>Barcode Label</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center" id="barcodePrintContent"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="printBarcodeLabel()">
                    <i class="fas fa-print me-2"></i>Print Label
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// ✅ GENERATE BARCODE
// ============================================
function generateBarcode(value) {
    const barcode = value || $('#barcode').val();
    if (!barcode) return;
    
    try {
        JsBarcode("#barcodeImage", barcode, {
            format: "CODE128",
            width: 2,
            height: 60,
            displayValue: true,
            fontSize: 16,
            font: "monospace",
            textAlign: "center",
            textMargin: 5,
            margin: 10,
            background: "#ffffff",
            lineColor: "#000000"
        });
    } catch(e) {
        console.error('Barcode generation error:', e);
    }
}

// ============================================
// ✅ GENERATE NEW BARCODE
// ============================================
function generateNewBarcode() {
    const newBarcode = 'BAR' + Date.now().toString().slice(-8) + Math.floor(Math.random() * 1000).toString().padStart(3, '0');
    $('#barcode').val(newBarcode);
    generateBarcode(newBarcode);
}

// ============================================
// ✅ PRINT BARCODE
// ============================================
function printBarcode() {
    const barcode = $('#barcode').val();
    if (!barcode) {
        Swal.fire('Error', 'Please generate a barcode first.', 'error');
        return;
    }
    
    const content = `
        <div style="padding: 20px; text-align: center;">
            <svg id="printBarcodeImage"></svg>
            <div style="margin-top: 10px; font-size: 18px; font-weight: bold;">${barcode}</div>
            <div style="margin-top: 5px; font-size: 12px; color: #666;">${$('#title').val() || 'Book Barcode'}</div>
        </div>
    `;
    
    $('#barcodePrintContent').html(content);
    
    setTimeout(function() {
        try {
            JsBarcode("#printBarcodeImage", barcode, {
                format: "CODE128",
                width: 2,
                height: 60,
                displayValue: false,
                margin: 10,
                background: "#ffffff",
                lineColor: "#000000"
            });
        } catch(e) {
            console.error('Print barcode error:', e);
        }
    }, 100);
    
    $('#barcodePrintModal').modal('show');
}

// ============================================
// ✅ PRINT BARCODE LABEL
// ============================================
function printBarcodeLabel() {
    const content = $('#barcodePrintContent').html();
    const printWindow = window.open('', '_blank', 'width=400,height=300');
    printWindow.document.write(`
        <html>
            <head>
                <title>Print Barcode</title>
                <style>
                    body { margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; height: 100vh; }
                    .label { text-align: center; padding: 20px; border: 1px solid #ddd; border-radius: 4px; }
                </style>
            </head>
            <body>
                <div class="label">${content}</div>
                <script>
                    window.onload = function() {
                        window.print();
                        window.close();
                    };
                <\/script>
            </body>
        </html>
    `);
    printWindow.document.close();
}

// ============================================
// ✅ SHOW ADD CATEGORY MODAL
// ============================================
function showAddCategory() {
    $('#newCategoryName').val('');
    $('#newCategoryDesc').val('');
    $('#addCategoryModal').modal('show');
}


// ============================================
// ✅ SHOW ADD AUTHOR MODAL
// ============================================
function showAddAuthor() {
    console.log('🔍 Opening Author Modal'); // ✅ Debug
    $('#newAuthorName').val('');
    $('#newAuthorBio').val('');
    $('#newAuthorNationality').val('');
    $('#addAuthorModal').modal('show');
}

// ============================================
// ✅ SHOW ADD PUBLISHER MODAL
// ============================================
function showAddPublisher() {
    console.log('🔍 Opening Publisher Modal'); // ✅ Debug
    $('#newPublisherName').val('');
    $('#newPublisherAddress').val('');
    $('#newPublisherPhone').val('');
    $('#newPublisherEmail').val('');
    $('#addPublisherModal').modal('show');
}

// ============================================
// ✅ SAVE NEW CATEGORY - Without Page Reload
// ============================================
function saveNewCategory() {
    const name = $('#newCategoryName').val().trim();
    if (!name) {
        Swal.fire('Error', 'Please enter category name.', 'error');
        return;
    }
    
    // Show loading
    Swal.fire({
        title: 'Adding Category...',
        text: 'Please wait...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: APP_URL + '/api/categories',
        method: 'POST',
        data: {
            name: name,
            description: $('#newCategoryDesc').val().trim(),
            csrf_token: CSRF_TOKEN
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        success: function(response) {
            Swal.close();
            
            if (response.success) {
                // ✅ Get the new category ID
                const categoryId = response.data?.id || response.id || Date.now();
                const categoryName = name;
                
                // ✅ Add to dropdown and select it
                const option = $('<option></option>')
                    .val(categoryId)
                    .text(categoryName)
                    .prop('selected', true);
                
                $('#category_id').append(option);
                
                // ✅ Close modal
                $('#addCategoryModal').modal('hide');
                
                // ✅ Clear modal fields
                $('#newCategoryName').val('');
                $('#newCategoryDesc').val('');
                
                // ✅ Show success
                Swal.fire({
                    icon: 'success',
                    title: 'Category Added!',
                    text: '"' + categoryName + '" has been added.',
                    timer: 1500,
                    showConfirmButton: false
                });
                
            } else {
                Swal.fire('Error', response.message || 'Failed to add category', 'error');
            }
        },
        error: function(xhr) {
            Swal.close();
            console.error('Error:', xhr);
            let message = 'Failed to add category';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) message = response.message;
            } catch(e) {}
            Swal.fire('Error', message, 'error');
        }
    });
}

// ============================================
// ✅ SAVE NEW AUTHOR - Without Page Reload
// ============================================
function saveNewAuthor() {
    const name = $('#newAuthorName').val().trim();
    if (!name) {
        Swal.fire('Error', 'Please enter author name.', 'error');
        return;
    }
    
    Swal.fire({
        title: 'Adding Author...',
        text: 'Please wait...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: APP_URL + '/api/authors',
        method: 'POST',
        data: {
            name: name,
            biography: $('#newAuthorBio').val().trim(),
            nationality: $('#newAuthorNationality').val().trim(),
            csrf_token: CSRF_TOKEN
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        success: function(response) {
            Swal.close();
            
            if (response.success) {
                const authorId = response.data?.id || response.id || Date.now();
                const authorName = name;
                
                // ✅ Add to dropdown and select it
                const option = $('<option></option>')
                    .val(authorId)
                    .text(authorName)
                    .prop('selected', true);
                
                $('#author_id').append(option);
                
                $('#addAuthorModal').modal('hide');
                $('#newAuthorName').val('');
                $('#newAuthorBio').val('');
                $('#newAuthorNationality').val('');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Author Added!',
                    text: '"' + authorName + '" has been added.',
                    timer: 1500,
                    showConfirmButton: false
                });
                
            } else {
                Swal.fire('Error', response.message || 'Failed to add author', 'error');
            }
        },
        error: function(xhr) {
            Swal.close();
            console.error('Error:', xhr);
            let message = 'Failed to add author';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) message = response.message;
            } catch(e) {}
            Swal.fire('Error', message, 'error');
        }
    });
}

// ============================================
// ✅ SAVE NEW PUBLISHER - Without Page Reload
// ============================================
function saveNewPublisher() {
    const name = $('#newPublisherName').val().trim();
    if (!name) {
        Swal.fire('Error', 'Please enter publisher name.', 'error');
        return;
    }
    
    Swal.fire({
        title: 'Adding Publisher...',
        text: 'Please wait...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: APP_URL + '/api/publishers',
        method: 'POST',
        data: {
            name: name,
            address: $('#newPublisherAddress').val().trim(),
            phone: $('#newPublisherPhone').val().trim(),
            email: $('#newPublisherEmail').val().trim(),
            csrf_token: CSRF_TOKEN
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        success: function(response) {
            Swal.close();
            
            if (response.success) {
                const publisherId = response.data?.id || response.id || Date.now();
                const publisherName = name;
                
                // ✅ Add to dropdown and select it
                const option = $('<option></option>')
                    .val(publisherId)
                    .text(publisherName)
                    .prop('selected', true);
                
                $('#publisher_id').append(option);
                
                $('#addPublisherModal').modal('hide');
                $('#newPublisherName').val('');
                $('#newPublisherAddress').val('');
                $('#newPublisherPhone').val('');
                $('#newPublisherEmail').val('');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Publisher Added!',
                    text: '"' + publisherName + '" has been added.',
                    timer: 1500,
                    showConfirmButton: false
                });
                
            } else {
                Swal.fire('Error', response.message || 'Failed to add publisher', 'error');
            }
        },
        error: function(xhr) {
            Swal.close();
            console.error('Error:', xhr);
            let message = 'Failed to add publisher';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) message = response.message;
            } catch(e) {}
            Swal.fire('Error', message, 'error');
        }
    });
}

// ============================================
// ✅ DOCUMENT READY
// ============================================
$(document).ready(function() {
    // Generate initial barcode
    generateBarcode($('#barcode').val());
    
    // Cover image preview
    $('#coverImage').change(function(e) {
        const reader = new FileReader();
        reader.onload = function(e) {
            $('#coverPreview img').attr('src', e.target.result);
        };
        reader.readAsDataURL(e.target.files[0]);
    });
    
    // Generate ISBN
    $('#generateISBNBtn').click(function() {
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
    
    // ✅ FORM SUBMIT - Fixed
    $('#bookForm').submit(function(e) {
        e.preventDefault();  // ✅ Prevent page reload
        
        const formData = new FormData(this);
        
        // ✅ Debug - log form data
        console.log('📤 Form data being sent:');
        for (let [key, value] of formData.entries()) {
            console.log(key + ': ' + value);
        }
        
        Swal.fire({
            title: 'Saving...',
            text: 'Please wait while we save the book.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: APP_URL + '/api/books',
            method: 'POST',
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
                        text: response.message + ' Barcode: ' + $('#barcode').val(),
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = APP_URL + '/views/books/index.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to save book'
                    });
                }
            },
            error: function(xhr) {
                console.error('❌ Error:', xhr);
                let message = 'Failed to save book';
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

<style>
#barcodeContainer {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border: 1px dashed #ddd;
    min-height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
}
#barcodeImage {
    max-width: 100%;
}
.required:after {
    content: " *";
    color: red;
}
</style>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>