<?php
/**
 * Return Book View
 */

// ✅ Load required files FIRST
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Member.php';

$page_title = 'Return Book';
$active_page = 'borrow';

require_login();
require_role('librarian');

$borrowModel = new Borrow();
$bookModel = new Book();
$memberModel = new Member();

$borrowId = $_GET['id'] ?? 0;
$borrowing = null;
if ($borrowId) {
    $borrowing = $borrowModel->getById($borrowId);
}

// Get active borrowings for dropdown
$activeBorrowings = $borrowModel->getAll(null, null, ['status' => 'borrowed']);

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-undo-alt me-2"></i>Return Book
    </h1>
    <a href="<?php echo APP_URL; ?>/views/borrow/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Borrowings
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-barcode me-2"></i>Process Book Return
        </h6>
    </div>
    <div class="card-body">
        <!-- Barcode Scanner Section -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <i class="fas fa-barcode me-2"></i>
                    <strong>Barcode Scanner:</strong> Scan the book barcode to auto-fill return information.
                    <div class="mt-2">
                        <div class="input-group">
                            <input type="text" class="form-control" id="barcodeScanner" 
                                   placeholder="Scan book barcode here..." autofocus>
                            <button class="btn btn-primary" type="button" onclick="searchByBarcode()">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form id="returnForm" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="borrow_id" id="borrowId" value="<?php echo $borrowing['id'] ?? ''; ?>">

            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-book me-2"></i>Borrowing Record
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Select Borrowing</label>
                                <select class="form-select" name="borrow_id_select" id="borrowSelect">
                                    <option value="">-- Select a borrowing record --</option>
                                    <?php foreach ($activeBorrowings as $record): ?>
                                        <option value="<?php echo $record['id']; ?>" 
                                                <?php echo ($borrowing && $borrowing['id'] == $record['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($record['book_title']); ?> - 
                                            <?php echo htmlspecialchars($record['member_name']); ?> 
                                            (Due: <?php echo date('M d, Y', strtotime($record['due_date'])); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div id="borrowInfo" style="<?php echo $borrowing ? '' : 'display:none;'; ?>">
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Book:</strong>
                                        <p id="infoBook" class="mb-1"><?php echo $borrowing ? htmlspecialchars($borrowing['book_title']) : '-'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Copy:</strong>
                                        <p id="infoCopy" class="mb-1"><?php echo $borrowing ? htmlspecialchars($borrowing['copy_number']) : '-'; ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Member:</strong>
                                        <p id="infoMember" class="mb-1"><?php echo $borrowing ? htmlspecialchars($borrowing['member_name']) : '-'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Due Date:</strong>
                                        <p id="infoDueDate" class="mb-1"><?php echo $borrowing ? date('M d, Y', strtotime($borrowing['due_date'])) : '-'; ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <strong>Status:</strong>
                                        <p id="infoStatus" class="mb-1"><?php echo $borrowing ? getStatusBadge($borrowing['status']) : '-'; ?></p>
                                    </div>
                                </div>
                                <?php if ($borrowing && isOverdue($borrowing['due_date'])): ?>
                                    <div class="alert alert-danger mt-2">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        This book is <strong><?php echo daysOverdue($borrowing['due_date']); ?> days overdue</strong>.
                                        Fine will be calculated.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-clipboard-check me-2"></i>Return Details
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Return Date</label>
                                <input type="date" class="form-control" name="return_date" 
                                       value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Book Condition</label>
                                <select class="form-select" name="condition">
                                    <option value="excellent">Excellent</option>
                                    <option value="good" selected>Good</option>
                                    <option value="fair">Fair</option>
                                    <option value="poor">Poor</option>
                                    <option value="damaged">Damaged</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="3" 
                                          placeholder="Any notes about the return..."></textarea>
                            </div>

                            <div id="fineInfo" style="display:none;">
                                <div class="alert alert-warning">
                                    <i class="fas fa-coins me-2"></i>
                                    <strong>Fine Amount:</strong> 
                                    <span id="fineAmount" class="h5">$0.00</span>
                                    <br>
                                    <small>Fine is calculated automatically based on overdue days.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end mt-3">
                <button type="reset" class="btn btn-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-undo-alt me-2"></i>Return Book
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// ============================================
// ✅ APP_URL from main.php
// ============================================
console.log('✅ APP_URL:', APP_URL);
console.log('✅ CSRF_TOKEN:', CSRF_TOKEN);

$(document).ready(function() {
    // ==========================================
    // BARCODE SCANNER
    // ==========================================
    $('#barcodeScanner').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            searchByBarcode();
        }
    });

    // ==========================================
    // SEARCH BY BARCODE
    // ==========================================
    window.searchByBarcode = function() {
        const barcode = $('#barcodeScanner').val().trim();
        if (!barcode) {
            Swal.fire('Error', 'Please scan or enter a barcode', 'error');
            return;
        }

        Swal.fire({
            title: 'Searching...',
            text: 'Looking for borrowing record...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: APP_URL + '/api/borrow/search-by-barcode',
            method: 'GET',
            data: { barcode: barcode },
            dataType: 'json',
            success: function(response) {
                Swal.close();
                console.log('✅ Barcode search response:', response);
                
                if (response.success && response.data) {
                    const record = response.data;
                    $('#borrowSelect').val(record.id).trigger('change');
                    $('#barcodeScanner').val('');
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Borrowing Found!',
                        text: record.book_title + ' - ' + record.member_name,
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Not Found',
                        text: response.message || 'No active borrowing found for this barcode'
                    });
                }
            },
            error: function(xhr) {
                Swal.close();
                console.error('❌ Search error:', xhr);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to search borrowing'
                });
            }
        });
    };

    // ==========================================
    // BORROW SELECTION
    // ==========================================
    $('#borrowSelect').on('change', function() {
        const id = $(this).val();
        if (id) {
            $('#borrowId').val(id);
            loadBorrowingInfo(id);
        } else {
            $('#borrowInfo').hide();
            $('#fineInfo').hide();
            $('#borrowId').val('');
        }
    });

    function loadBorrowingInfo(id) {
        $.ajax({
            url: APP_URL + '/api/borrow/' + id,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log('✅ Borrow info response:', response);
                
                if (response.success) {
                    const data = response.data;
                    $('#infoBook').text(data.book_title || '-');
                    $('#infoCopy').text(data.copy_number || data.copy_barcode || '-');
                    $('#infoMember').text(data.member_name || '-');
                    $('#infoDueDate').text(formatDate(data.due_date));
                    $('#infoStatus').html(getStatusBadgeHtml(data.status));
                    $('#borrowInfo').show();

                    // Check for overdue
                    if (data.due_date && isOverdue(data.due_date)) {
                        const days = daysOverdue(data.due_date);
                        const finePerDay = 1.00; // Get from settings
                        const fine = days * finePerDay;
                        $('#fineInfo').show();
                        $('#fineAmount').text('$' + fine.toFixed(2));
                    } else {
                        $('#fineInfo').hide();
                    }
                }
            },
            error: function(xhr) {
                console.error('❌ Error loading borrow info:', xhr);
                Swal.fire('Error', 'Failed to load borrowing information', 'error');
            }
        });
    }

    // ==========================================
    // HELPER FUNCTIONS
    // ==========================================
    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { 
            month: 'short', 
            day: 'numeric', 
            year: 'numeric' 
        });
    }

    function isOverdue(dueDate) {
        const due = new Date(dueDate);
        const now = new Date();
        return due < now;
    }

    function daysOverdue(dueDate) {
        const due = new Date(dueDate);
        const now = new Date();
        const diff = Math.ceil((now - due) / (1000 * 60 * 60 * 24));
        return Math.max(0, diff);
    }

    function getStatusBadgeHtml(status) {
        const colors = {
            'borrowed': 'warning',
            'returned': 'success',
            'overdue': 'danger',
            'lost': 'dark',
            'damaged': 'danger',
            'renewed': 'info'
        };
        const color = colors[status] || 'secondary';
        const label = status.charAt(0).toUpperCase() + status.slice(1);
        return `<span class="badge bg-${color}">${label}</span>`;
    }

    // ==========================================
    // FORM SUBMISSION
    // ==========================================
    $('#returnForm').on('submit', function(e) {
        e.preventDefault();
        
        const id = $('#borrowId').val();
        if (!id) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Please select a borrowing record'
            });
            return;
        }

        const formData = $(this).serialize();
        console.log('📤 Form data:', formData);

        Swal.fire({
            title: 'Processing Return...',
            text: 'Please wait while we process the return.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: APP_URL + '/api/borrow/' + id,
            method: 'PUT',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            dataType: 'json',
            success: function(response) {
                console.log('✅ Return success:', response);
                Swal.close();
                
                if (response.success) {
                    let message = response.message || 'Book returned successfully';
                    if (response.data && response.data.fine_amount > 0) {
                        message += ' Fine: $' + response.data.fine_amount.toFixed(2);
                    }
                    Swal.fire({
                        icon: 'success',
                        title: '✅ Returned!',
                        text: message,
                        timer: 3000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = APP_URL + '/views/borrow/index.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to return book'
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.close();
                console.error('❌ Return error:', xhr, status, error);
                console.error('Response:', xhr.responseText);
                
                let message = 'Failed to return book';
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

    // ==========================================
    // RESET
    // ==========================================
    $('button[type="reset"]').on('click', function(e) {
        e.preventDefault();
        $('#barcodeScanner').val('');
        $('#borrowSelect').val('');
        $('#borrowId').val('');
        $('#borrowInfo').hide();
        $('#fineInfo').hide();
        $('textarea[name="notes"]').val('');
        $('input[name="return_date"]').val('<?php echo date("Y-m-d"); ?>');
        $('#barcodeScanner').focus();
    });

    // ==========================================
    // LOAD INITIAL BORROWING IF ID EXISTS
    // ==========================================
    <?php if ($borrowing): ?>
        $('#borrowSelect').val(<?php echo $borrowing['id']; ?>).trigger('change');
    <?php endif; ?>
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>