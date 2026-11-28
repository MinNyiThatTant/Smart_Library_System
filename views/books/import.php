<?php
$page_title = 'Import Books';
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

// ✅ Check login and permission
require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'You do not have permission to import books.';
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

// ✅ Download sample CSV
if (isset($_GET['download_sample'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sample_books_import.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'title', 'subtitle', 'isbn', 'barcode', 'call_number', 
        'edition', 'volume', 'language', 'pages', 'publication_year',
        'category', 'author', 'publisher', 'shelf', 'rack_number',
        'total_copies', 'price', 'purchase_date', 'keywords',
        'is_reference', 'is_rare', 'description', 'notes'
    ]);
    fputcsv($output, [
        'Harry Potter and the Philosopher\'s Stone', '', '9780747532699', 'BAR000001', 'FIC-ROW-001',
        '1st', '1', 'English', '223', '1997',
        'Fiction', 'J.K. Rowling', 'Penguin Random House', 'Fiction A', 'A-01',
        '5', '19.99', '2024-01-15', 'fantasy, magic, adventure',
        '0', '0', 'The first novel in the Harry Potter series', ''
    ]);
    fputcsv($output, [
        'A Game of Thrones', '', '9780553103540', 'BAR000002', 'FIC-MAR-001',
        '1st', '1', 'English', '694', '1996',
        'Fiction', 'George R.R. Martin', 'Penguin Random House', 'Fiction B', 'B-02',
        '3', '29.99', '2024-01-15', 'fantasy, epic, medieval',
        '0', '0', 'First novel in the A Song of Ice and Fire series', ''
    ]);
    fclose($output);
    exit;
}

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-file-import me-2"></i>Import Books
    </h1>
    <div>
        <a href="<?php echo APP_URL; ?>/views/books/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Books
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <!-- ========================================== -->
        <!-- ✅ HOW TO IMPORT - ALWAYS VISIBLE          -->
        <!-- ========================================== -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-info-circle me-2"></i>How to Import Books
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <div class="step-circle bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                            1
                        </div>
                        <h6 class="mt-2">Download</h6>
                        <p class="text-muted small">Download the sample CSV file below</p>
                    </div>
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <div class="step-circle bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                            2
                        </div>
                        <h6 class="mt-2">Fill Data</h6>
                        <p class="text-muted small">Fill in your book data in the CSV file</p>
                    </div>
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <div class="step-circle bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                            3
                        </div>
                        <h6 class="mt-2">Upload</h6>
                        <p class="text-muted small">Upload the CSV file using the form below</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="step-circle bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                            4
                        </div>
                        <h6 class="mt-2">Import</h6>
                        <p class="text-muted small">Click "Import Books" button</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upload Form -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-upload me-2"></i>Upload CSV File
                </h6>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <a href="?download_sample=1" class="btn btn-success btn-lg">
                        <i class="fas fa-download me-2"></i>Download Sample CSV
                    </a>
                </div>

                <hr>

                <form id="importForm" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select CSV File <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="csv_file" id="csvFile" 
                               accept=".csv" required>
                        <small class="text-muted">Supported: .csv (Max 10MB)</small>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="skip_first_row" id="skipFirstRow" checked>
                            <label class="form-check-label" for="skipFirstRow">
                                Skip first row (headers)
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Delimiter</label>
                        <select class="form-select" name="delimiter">
                            <option value=",">Comma (,)</option>
                            <option value=";">Semicolon (;)</option>
                            <option value="	">Tab</option>
                        </select>
                    </div>

                    <div class="text-end">
                        <button type="reset" class="btn btn-secondary me-2">
                            <i class="fas fa-undo me-2"></i>Reset
                        </button>
                        <button type="submit" class="btn btn-primary btn-lg" id="importBtn">
                            <i class="fas fa-upload me-2"></i>Import Books
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- ✅ Column Reference - ALWAYS VISIBLE       -->
        <!-- ========================================== -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-table me-2"></i>CSV Column Reference
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Column</th>
                                <th>Description</th>
                                <th>Required</th>
                                <th>Example</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-danger">
                                <td><code>title</code></td>
                                <td>Book title</td>
                                <td><span class="badge bg-danger">Yes</span></td>
                                <td>Harry Potter</td>
                            </tr>
                            <tr class="table-danger">
                                <td><code>category</code></td>
                                <td>Category name (auto-create)</td>
                                <td><span class="badge bg-danger">Yes</span></td>
                                <td>Fiction</td>
                            </tr>
                            <tr class="table-danger">
                                <td><code>author</code></td>
                                <td>Author name (auto-create)</td>
                                <td><span class="badge bg-danger">Yes</span></td>
                                <td>J.K. Rowling</td>
                            </tr>
                            <tr>
                                <td><code>subtitle</code></td>
                                <td>Book subtitle</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>The Philosopher's Stone</td>
                            </tr>
                            <tr>
                                <td><code>isbn</code></td>
                                <td>ISBN number</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>9780747532699</td>
                            </tr>
                            <tr>
                                <td><code>barcode</code></td>
                                <td>Barcode (auto-generate if empty)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>BAR000001</td>
                            </tr>
                            <tr>
                                <td><code>call_number</code></td>
                                <td>Call number</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>FIC-ROW-001</td>
                            </tr>
                            <tr>
                                <td><code>edition</code></td>
                                <td>Edition</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>1st</td>
                            </tr>
                            <tr>
                                <td><code>volume</code></td>
                                <td>Volume</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Vol. 1</td>
                            </tr>
                            <tr>
                                <td><code>language</code></td>
                                <td>Language (default: English)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>English</td>
                            </tr>
                            <tr>
                                <td><code>pages</code></td>
                                <td>Number of pages</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>223</td>
                            </tr>
                            <tr>
                                <td><code>publication_year</code></td>
                                <td>Year published</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>1997</td>
                            </tr>
                            <tr>
                                <td><code>publisher</code></td>
                                <td>Publisher name (auto-create)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Penguin Random House</td>
                            </tr>
                            <tr>
                                <td><code>shelf</code></td>
                                <td>Shelf location</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Fiction A</td>
                            </tr>
                            <tr>
                                <td><code>rack_number</code></td>
                                <td>Rack number</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>A-01</td>
                            </tr>
                            <tr>
                                <td><code>total_copies</code></td>
                                <td>Number of copies (default: 1)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>5</td>
                            </tr>
                            <tr>
                                <td><code>price</code></td>
                                <td>Price in MMK</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>19999.00</td>
                            </tr>
                            <tr>
                                <td><code>purchase_date</code></td>
                                <td>Purchase date (YYYY-MM-DD)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>2024-01-15</td>
                            </tr>
                            <tr>
                                <td><code>keywords</code></td>
                                <td>Keywords separated by commas</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>fantasy, magic, adventure</td>
                            </tr>
                            <tr>
                                <td><code>is_reference</code></td>
                                <td>Reference book (0 or 1)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>0</td>
                            </tr>
                            <tr>
                                <td><code>is_rare</code></td>
                                <td>Rare book (0 or 1)</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>0</td>
                            </tr>
                            <tr>
                                <td><code>description</code></td>
                                <td>Book description</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>The first novel...</td>
                            </tr>
                            <tr>
                                <td><code>notes</code></td>
                                <td>Additional notes</td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>---</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-2">
                    <span class="badge bg-danger">Yes</span> = Required Column &nbsp;&nbsp;
                    <span class="badge bg-secondary">No</span> = Optional Column
                </div>
            </div>
        </div>

        <!-- Import History -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-history me-2"></i>Recent Imports
                </h6>
            </div>
            <div class="card-body" id="importHistory">
                <div class="text-center text-muted">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <p>No import history available</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Import Progress Modal                   -->
<!-- ========================================== -->
<div class="modal fade" id="importProgressModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-spinner fa-spin me-2"></i>Importing Books...</h5>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <div class="progress mb-3">
                    <div id="importProgress" class="progress-bar progress-bar-striped progress-bar-animated" 
                         style="width: 0%">0%</div>
                </div>
                <p id="importStatus" class="text-center">Processing...</p>
                <p id="importDetail" class="text-center text-muted small"></p>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- ✅ Import Result Modal                     -->
<!-- ========================================== -->
<div class="modal fade" id="importResultModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Import Complete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="importResultBody">
                <!-- Result will be displayed here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.location.href='<?php echo APP_URL; ?>/views/books/index.php'">
                    <i class="fas fa-book me-2"></i>View Books
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// ✅ IMPORT FORM SUBMIT
// ============================================
$('#importForm').submit(function(e) {
    e.preventDefault();
    
    const file = $('#csvFile')[0].files[0];
    if (!file) {
        Swal.fire('Error', 'Please select a CSV file.', 'error');
        return;
    }
    
    const formData = new FormData(this);
    
    // Show progress modal
    $('#importProgressModal').modal('show');
    $('#importProgress').css('width', '0%').text('0%');
    $('#importStatus').text('Reading file...');
    
    $.ajax({
        url: APP_URL + '/api/books/import.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': CSRF_TOKEN
        },
        xhr: function() {
            const xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    $('#importProgress').css('width', percent + '%').text(percent + '%');
                    $('#importStatus').text('Uploading... ' + percent + '%');
                }
            });
            return xhr;
        },
        success: function(response) {
            $('#importProgressModal').modal('hide');
            
            if (response.success) {
                // Show result
                let html = `
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>${response.message}</strong>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="card bg-light p-3 text-center">
                                <h3 class="text-success">${response.data.total_imported || 0}</h3>
                                <small>Imported</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card bg-light p-3 text-center">
                                <h3 class="text-danger">${response.data.total_failed || 0}</h3>
                                <small>Failed</small>
                            </div>
                        </div>
                    </div>
                `;
                
                if (response.data.errors && response.data.errors.length > 0) {
                    html += `<div class="mt-3">
                        <h6>Errors:</h6>
                        <ul class="text-danger">`;
                    response.data.errors.forEach(function(error) {
                        html += `<li>${error}</li>`;
                    });
                    html += `</ul></div>`;
                }
                
                $('#importResultBody').html(html);
                $('#importResultModal').modal('show');
                
                // Update import history
                loadImportHistory();
                
            } else {
                Swal.fire('Error', response.message || 'Failed to import books', 'error');
            }
        },
        error: function(xhr) {
            $('#importProgressModal').modal('hide');
            
            let message = 'Failed to import books';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                    message = response.message;
                }
            } catch(e) {}
            
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message
            });
        }
    });
});

// ============================================
// ✅ LOAD IMPORT HISTORY
// ============================================
function loadImportHistory() {
    $.ajax({
        url: APP_URL + '/api/books/import-history',
        method: 'GET',
        success: function(response) {
            if (response.success && response.data && response.data.length > 0) {
                let html = '<div class="table-responsive"><table class="table table-sm">';
                html += `
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Imported</th>
                            <th>Failed</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                `;
                
                response.data.forEach(function(item) {
                    const statusBadge = item.status === 'completed' 
                        ? '<span class="badge bg-success">Completed</span>'
                        : '<span class="badge bg-warning">Processing</span>';
                    html += `
                        <tr>
                            <td>${item.created_at}</td>
                            <td>${item.total_imported || 0}</td>
                            <td>${item.total_failed || 0}</td>
                            <td>${statusBadge}</td>
                        </tr>
                    `;
                });
                
                html += '</tbody></table></div>';
                $('#importHistory').html(html);
            }
        }
    });
}

// ============================================
// ✅ FILE VALIDATION
// ============================================
$('#csvFile').change(function(e) {
    const file = this.files[0];
    if (file) {
        const extension = file.name.split('.').pop().toLowerCase();
        if (extension !== 'csv') {
            Swal.fire('Warning', 'Please select a CSV file.', 'warning');
            $(this).val('');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            Swal.fire('Warning', 'File size must be less than 10MB.', 'warning');
            $(this).val('');
            return;
        }
        // Show file name
        $(this).next('.form-text').remove();
        $(this).after(`<div class="form-text text-success"><i class="fas fa-check-circle me-1"></i> Selected: ${file.name} (${(file.size / 1024).toFixed(1)} KB)</div>`);
    }
});

// ============================================
// ✅ LOAD IMPORT HISTORY ON PAGE LOAD
// ============================================
$(document).ready(function() {
    loadImportHistory();
});
</script>

<style>
.step-circle {
    width: 60px;
    height: 60px;
    font-size: 24px;
    font-weight: bold;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    transition: transform 0.3s;
}
.step-circle:hover {
    transform: scale(1.1);
}
#importProgressModal .modal-body {
    padding: 30px;
}
</style>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>