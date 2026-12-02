<?php

/**
 * Return Book View
 */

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

// Get fine settings from database
require_once __DIR__ . '/../../models/Setting.php';
$settingModel = new Setting();
$finePerDay = $settingModel->getFinePerDay();
$gracePeriod = $settingModel->getGracePeriod();
$maxFineAmount = $settingModel->getMaxFineAmount();

$borrowId = $_GET['id'] ?? 0;
$borrowing = null;
if ($borrowId) {
    $borrowing = $borrowModel->getById($borrowId);
}

// Get all active borrowings for the dropdown
$activeBorrowings = $borrowModel->getActiveBorrowingsList();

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
        <!-- Barcode Scanner -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <div class="row align-items-center">
                        <div class="col-md-2">
                            <i class="fas fa-barcode fa-3x"></i>
                        </div>
                        <div class="col-md-10">
                            <strong>Barcode Scanner:</strong> Scan the book barcode (scanner auto-sends Enter).
                            <div class="mt-2">
                                <div class="input-group">
                                    <span class="input-group-text bg-primary text-white">
                                        <i class="fas fa-barcode"></i>
                                    </span>
                                    <input type="text" class="form-control form-control-lg" id="barcodeScanner"
                                        placeholder="Scan book barcode here..." autofocus autocomplete="off">
                                    <button class="btn btn-primary" type="button" onclick="searchByBarcode()">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <button class="btn btn-secondary" type="button" onclick="clearBarcode()">
                                        <i class="fas fa-times"></i> Clear
                                    </button>
                                </div>
                                <div id="barcodeStatus" class="mt-2"></div>
                            </div>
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
                                <label class="form-label">Or Select Borrowing</label>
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
                                    <span id="fineAmount" class="h5">0 ကျပ်</span>
                                    <br>
                                    <small>
                                        Fine is calculated automatically based on overdue days.
                                        <?php if ($gracePeriod > 0): ?>
                                            <br>Grace period: <?php echo $gracePeriod; ?> day(s)
                                        <?php endif; ?>
                                    </small>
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
    // Settings
    // ============================================
    const FINE_PER_DAY = <?php echo (float)$finePerDay; ?>;
    const GRACE_PERIOD = <?php echo (int)$gracePeriod; ?>;
    const MAX_FINE_AMOUNT = <?php echo (float)$maxFineAmount; ?>;

    console.log('Fine settings:', {
        FINE_PER_DAY,
        GRACE_PERIOD,
        MAX_FINE_AMOUNT
    });

    // ============================================
    // Global Variables
    // ============================================
    console.log('APP_URL:', APP_URL);
    console.log('CSRF_TOKEN:', CSRF_TOKEN);

    // Prevent duplicate search
    let isSearchingBarcode = false;

    // ============================================
    // Document Ready
    // ============================================
    $(document).ready(function() {
        // Focus barcode scanner
        $('#barcodeScanner').focus();

        // ==========================================
        // BARCODE SCANNER - Enter key ONLY
        // ==========================================
        // auto send key
        $('#barcodeScanner').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                searchByBarcode();
            }
        });

        // delete input auto-search, use key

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

        // ==========================================
        // FORM SUBMISSION
        // ==========================================
        $('#returnForm').on('submit', function(e) {
            e.preventDefault();

            const id = $('#borrowId').val();
            if (!id) {
                Swal.fire('Error', 'Please select a borrowing record', 'error');
                return;
            }

            // use formData
            const formData = new FormData(this);
            formData.append('_method', 'PUT');
            formData.append('csrf_token', CSRF_TOKEN);

            Swal.fire({
                title: 'Processing Return...',
                text: 'Please wait...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: APP_URL + '/api/borrow/index.php?id=' + id,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        let message = response.message || 'Book returned successfully';
                        if (response.data && response.data.fine_amount > 0) {
                            message += ' Fine: ' + response.data.fine_amount.toLocaleString() + ' ကျပ်'; // ✅ "ကျပ်"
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
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.close();
                    let message = 'Failed to return book';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) message = response.message;
                    } catch (e) {}
                    Swal.fire('Error (' + xhr.status + ')', message, 'error');
                }
            });
        });

        // ==========================================
        // RESET BUTTON
        // ==========================================
        $('button[type="reset"]').on('click', function(e) {
            e.preventDefault();
            $('#barcodeScanner').val('');
            $('#barcodeStatus').html('');
            $('#borrowSelect').val('');
            $('#borrowId').val('');
            $('#borrowInfo').hide();
            $('#fineInfo').hide();
            $('textarea[name="notes"]').val('');
            $('input[name="return_date"]').val('<?php echo date("Y-m-d"); ?>');
            $('#barcodeScanner').focus();
            isSearchingBarcode = false;
        });

        // ==========================================
        // LOAD INITIAL BORROWING IF ID EXISTS
        // ==========================================
        <?php if ($borrowing): ?>
            $('#borrowSelect').val(<?php echo $borrowing['id']; ?>).trigger('change');
        <?php endif; ?>
    });

    // ============================================
    // SEARCH BY BARCODE
    // ============================================
    function searchByBarcode() {
        const barcode = $('#barcodeScanner').val().trim();

        if (!barcode) {
            $('#barcodeStatus').html(`
            <div class="alert alert-warning py-2 mb-0">
                <i class="fas fa-exclamation-triangle me-1"></i>
                Please scan or enter a barcode
            </div>
        `);
            $('#barcodeScanner').focus();
            return;
        }

        if (isSearchingBarcode) {
            console.log('⏭Already searching, skipping');
            return;
        }

        isSearchingBarcode = true;

        $('#barcodeStatus').html(`
        <div class="alert alert-info py-2 mb-0">
            <i class="fas fa-spinner fa-spin me-1"></i>
            Searching for barcode: <strong>${barcode}</strong>
        </div>
    `);

        $.ajax({
            url: APP_URL + '/api/borrow/search-by-barcode.php',
            method: 'GET',
            data: {
                barcode: barcode
            },
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                isSearchingBarcode = false;

                if (response.success && response.data) {
                    const record = response.data;

                    // Show success status
                    $('#barcodeStatus').html(`
                    <div class="alert alert-success py-2 mb-0">
                        <i class="fas fa-check-circle me-1"></i>
                        <strong>Found:</strong> ${record.book_title} - ${record.member_name}
                        <br>
                        <small class="text-muted">
                            Due: ${formatDate(record.due_date)} | Barcode: <code>${barcode}</code>
                        </small>
                    </div>
                `);

                    // Auto-select
                    $('#borrowSelect').val(record.id).trigger('change');

                    // Clear input only after success
                    $('#barcodeScanner').val('').focus();

                } else {
                    $('#barcodeStatus').html(`
                    <div class="alert alert-danger py-2 mb-0">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        <strong>Not Found:</strong>
                        No active borrowing found for barcode: <code>${barcode}</code>
                    </div>
                `);

                    $('#barcodeScanner').addClass('is-invalid');
                    setTimeout(function() {
                        $('#barcodeScanner').removeClass('is-invalid');
                    }, 10000);

                    // Clear input on failure 
                    $('#barcodeScanner').val('').focus();
                }
            },
            error: function(xhr) {
                isSearchingBarcode = false;
                $('#barcodeStatus').html(`
                <div class="alert alert-danger py-2 mb-0">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    Error searching barcode. Please try again.
                </div>
            `);
            }
        });
    }

    // ============================================
    // CLEAR BARCODE
    // ============================================
    function clearBarcode() {
        $('#barcodeScanner').val('').focus();
        $('#barcodeStatus').html('');
        $('#barcodeScanner').removeClass('is-invalid');
        isSearchingBarcode = false;
    }

    // ============================================
    // LOAD BORROWING INFO
    // ============================================
    function loadBorrowingInfo(id) {
        $.ajax({
            url: APP_URL + '/api/borrow/index.php?id=' + id,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const data = response.data;

                    // Display book info
                    $('#infoBook').text(data.book_title || '-');
                    $('#infoCopy').text(data.copy_number || data.copy_barcode || '-');
                    $('#infoMember').text(data.member_name || '-');
                    $('#infoDueDate').text(formatDate(data.due_date));

                    // Status — Dynamic, check overdue
                    $('#infoStatus').html(getStatusBadgeHtml(data.status, data.due_date));

                    $('#borrowInfo').show();

                    // Dynamic Overdue Check
                    const overdue = data.due_date && isOverdue(data.due_date);

                    if (overdue) {
                        const days = daysOverdue(data.due_date);
                        const chargeableDays = Math.max(0, days - GRACE_PERIOD);
                        let fine = chargeableDays * FINE_PER_DAY;

                        // check maxfine
                        if (fine > MAX_FINE_AMOUNT) {
                            fine = MAX_FINE_AMOUNT;
                        }

                        // MMK format
                        const fineFormatted = fine.toLocaleString() + ' ကျပ်';

                        // Show fine info
                        $('#fineInfo').show();
                        $('#fineAmount').text(fineFormatted);

                        // Show overdue alert (if not exists)
                        if ($('#overdueAlert').length === 0) {
                            $('#borrowInfo').append(`
            <div id="overdueAlert" class="alert alert-danger mt-2">
                <i class="fas fa-exclamation-triangle me-2"></i>
                This book is <strong>${days} days overdue</strong>.
                Fine will be calculated (${fineFormatted}).
            </div>
        `);
                        } else {
                            $('#overdueAlert').html(`
            <i class="fas fa-exclamation-triangle me-2"></i>
            This book is <strong>${days} days overdue</strong>.
            Fine will be calculated (${fineFormatted}).
        `);
                        }
                    } else {
                        // Hide alert if not overdue
                        $('#fineInfo').hide();
                        $('#overdueAlert').remove();
                    }
                }
            },
            error: function(xhr) {
                console.error('❌ Error loading borrow info:', xhr);
            }
        });
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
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
        return new Date(dueDate) < new Date();
    }

    function daysOverdue(dueDate) {
        const diff = Math.ceil((new Date() - new Date(dueDate)) / (1000 * 60 * 60 * 24));
        return Math.max(0, diff);
    }

    function getStatusBadgeHtml(status, dueDate = null) {
        // Dynamic Overdue Check
        // show overdue if borrowed over
        if ((status === 'borrowed' || status === 'renewed') && dueDate && isOverdue(dueDate)) {
            status = 'overdue';
        }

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


    // ============================================
    // BARCODE SCANNER — Return Page
    // ============================================

    const returnScanner = new BarcodeScanner('#barcodeScanner', {
        placeholder: '🔍 Scan book barcode to return...',
        minLength: 3,
        onScan: function(value) {
            console.log('📷 Return scan:', value);
            searchByBarcode();
        }
    });

    // F2 shortcut
    document.addEventListener('keydown', function(e) {
        if (e.key === 'F2') {
            e.preventDefault();
            returnScanner.focus();
            Swal.fire({
                icon: 'info',
                title: 'Scan Mode',
                text: 'Scan book barcode to return',
                timer: 1000,
                showConfirmButton: false
            });
        }
    });

    console.log('Return scanner ready — F2: Scan');
</script>

<style>
    #barcodeScanner {
        font-size: 18px;
        font-family: monospace;
        letter-spacing: 2px;
    }

    #barcodeScanner:focus {
        border-color: #4e73df;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }

    #barcodeScanner.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }

    #barcodeStatus {
        min-height: 40px;
        font-size: 14px;
    }

    #barcodeStatus .alert {
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>