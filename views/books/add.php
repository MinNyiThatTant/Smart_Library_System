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

// ❌ Auto-generate barcode မလုပ်တော့ပါ (USB Scanner နဲ့ ဖတ်မယ်)
// $barcode = generateBarcode();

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

                    <!-- ✅ Barcode - USB Scanner Input -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Barcode <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                <input type="text" class="form-control" name="barcode" id="barcode"
                                       placeholder="Scan barcode here..."
                                       autocomplete="off" required autofocus>
                                <button class="btn btn-info" type="button" onclick="printBarcode()" title="Print Barcode">
                                    <i class="fas fa-print"></i>
                                </button>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Scan with Barcode Scanner!
                            </small>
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

                    <!-- Category & Author -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" id="category_id" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Manage categories in
                                <a href="<?php echo APP_URL; ?>/views/settings/categories.php" target="_blank">
                                    Settings → Categories
                                </a>
                            </small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Author <span class="text-danger">*</span></label>
                            <select class="form-select" name="author_id" id="author_id" required>
                                <option value="">-- Select Author --</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?php echo $author['id']; ?>">
                                        <?php echo htmlspecialchars($author['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Manage authors in
                                <a href="<?php echo APP_URL; ?>/views/settings/authors.php" target="_blank">
                                    Settings → Authors
                                </a>
                            </small>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Publisher</label>
                            <select class="form-select" name="publisher_id" id="publisher_id">
                                <option value="">-- Select Publisher --</option>
                                <?php foreach ($publishers as $publisher): ?>
                                    <option value="<?php echo $publisher['id']; ?>">
                                        <?php echo htmlspecialchars($publisher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Manage publishers in
                                <a href="<?php echo APP_URL; ?>/views/settings/publishers.php" target="_blank">
                                    Settings → Publishers
                                </a>
                            </small>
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
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Manage Shelves in
                                <a href="<?php echo APP_URL; ?>/views/settings/shelves.php" target="_blank">
                                    Settings → Shelves
                                </a>
                            </small>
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
                            <!-- ❌ Generate Barcode button ဖျက်လိုက်ပါ (USB Scanner သုံးမယ်) -->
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
    // ✅ GENERATE BARCODE IMAGE (from input value)
    // ============================================
    function generateBarcode(value) {
        const barcode = value || $('#barcode').val().trim();
        if (!barcode) {
            $('#barcodeImage').empty();
            return;
        }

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
        } catch (e) {
            console.error('Barcode generation error:', e);
        }
    }

    // ============================================
    // ✅ PRINT BARCODE
    // ============================================
    function printBarcode() {
        const barcode = $('#barcode').val().trim();
        if (!barcode) {
            Swal.fire('Error', 'Please scan or enter a barcode first.', 'error');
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
            } catch (e) {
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
    // ✅ DOCUMENT READY
    // ============================================
    $(document).ready(function() {
        // ✅ Page ဖွင့်တာနဲ့ barcode field ကို focus လုပ်ပါ (USB Scanner အတွက်)
        $('#barcode').focus();

        // ✅ USB Scanner နဲ့ ဖတ်တာနဲ့ (input event) barcode image ကို update လုပ်ပါ
        $('#barcode').on('input', function() {
            const barcode = $(this).val().trim();
            if (barcode.length >= 3) {
                generateBarcode(barcode);
            } else {
                $('#barcodeImage').empty();
            }
        });

        // ✅ Scanner က Enter key auto နှိပ်တာနဲ့ နောက် field (title) ကို focus လုပ်ပါ
        $('#barcode').on('keypress', function(e) {
            if (e.which === 13) { // Enter
                e.preventDefault();
                const barcode = $(this).val().trim();
                if (barcode) {
                    generateBarcode(barcode);
                    $('#title').focus();
                }
            }
        });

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

        // ✅ FORM SUBMIT
        $('#bookForm').submit(function(e) {
            e.preventDefault();

            // ✅ Barcode ကို မဖြစ်မနေ စစ်ဆေးပါ
            const barcode = $('#barcode').val().trim();
            if (!barcode) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Barcode Required',
                    text: 'Please scan or enter a barcode before saving.'
                });
                $('#barcode').focus();
                return;
            }

            const formData = new FormData(this);

            // Debug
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
                url: APP_URL + '/api/books/index.php',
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
                            text: response.message + ' Barcode: ' + barcode,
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
                    } catch (e) {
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