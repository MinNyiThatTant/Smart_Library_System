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
require_once __DIR__ . '/../../models/Setting.php';

$page_title = 'Return Book';
$active_page = 'borrow';

require_login();
require_role('librarian');

$borrowModel = new Borrow();
$bookModel = new Book();
$memberModel = new Member();
$settingModel = new Setting();

// Get fine settings from database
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
        <form id="returnForm" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="borrow_id" id="borrowId" value="<?php echo htmlspecialchars($borrowing['id'] ?? ''); ?>">

            <!-- Barcode Scanner -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="alert alert-info alert-permanent mb-0">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <i class="fas fa-barcode fa-3x"></i>
                            </div>
                            <div class="col-md-10">
                                <strong>Barcode Scanner:</strong> Scan the book barcode.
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
                                            (Due: <?php echo date('d M Y', strtotime($record['due_date'])); ?>)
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
                                        <p id="infoCopy" class="mb-1"><?php echo $borrowing ? htmlspecialchars($borrowing['copy_number'] ?? $borrowing['copy_barcode'] ?? '-') : '-'; ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Member:</strong>
                                        <p id="infoMember" class="mb-1"><?php echo $borrowing ? htmlspecialchars($borrowing['member_name']) : '-'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Borrow Date:</strong>
                                        <p id="infoBorrowDate" class="mb-1"><?php echo ($borrowing && !empty($borrowing['borrow_date'])) ? date('d M Y', strtotime($borrowing['borrow_date'])) : '-'; ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Due Date:</strong>
                                        <p id="infoDueDate" class="mb-1"><?php echo ($borrowing && !empty($borrowing['due_date'])) ? date('d M Y', strtotime($borrowing['due_date'])) : '-'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Days Status:</strong>
                                        <p id="infoDaysLeft" class="mb-1">-</p>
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
                                <div class="alert alert-warning alert-permanent mb-0">
                                    <i class="fas fa-coins me-2"></i>
                                    <strong>Fine Amount:</strong>
                                    <span id="fineAmount" class="h5">0 ကျပ်</span>
                                    <br>
                                    <small>
                                        Fine is calculated automatically based on overdue days (as of today).
                                        <?php if ($gracePeriod > 0): ?>
                                            <br>Grace period: <?php echo (int)$gracePeriod; ?> day(s)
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
    let scannerInstance = null;

    console.log('Fine settings:', { FINE_PER_DAY, GRACE_PERIOD, MAX_FINE_AMOUNT });

    // ============================================
    // Document Ready
    // ============================================
    $(document).ready(function() {
        // Initialize BarcodeScanner library if loaded
        if (typeof window.initBarcodeScanner === 'function') {
            scannerInstance = window.initBarcodeScanner('#barcodeScanner', {
                minLength: 3,
                maxDelay: 100,
                autoFocus: true,
                clearOnScan: false,
                sound: true,
                visual: true,
                placeholder: 'Scan book barcode here...',
                onScan: function(code) {
                    searchByBarcode(code);
                }
            });
        } else {
            $('#barcodeScanner').focus();
            $('#barcodeScanner').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchByBarcode();
                }
            });
        }

        // BORROW SELECTION
        $('#borrowSelect').on('change', function() {
            const id = $(this).val();
            if (id) {
                $('#borrowId').val(id);
                loadBorrowingInfo(id);
            } else {
                $('#borrowInfo').hide();
                $('#fineInfo').hide();
                $('#overdueAlert').remove();
                $('#borrowId').val('');
            }
        });

        // FORM SUBMISSION
        $('#returnForm').on('submit', function(e) {
            e.preventDefault();

            const id = $('#borrowId').val();
            if (!id) {
                Swal.fire('Error', 'Please select a borrowing record', 'error');
                return;
            }

            const formData = new FormData(this);
            formData.append('_method', 'PUT');
            if (typeof CSRF_TOKEN !== 'undefined') {
                formData.append('csrf_token', CSRF_TOKEN);
            }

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
                headers: (typeof CSRF_TOKEN !== 'undefined') ? { 'X-CSRF-TOKEN': CSRF_TOKEN } : {},
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        let message = response.message || 'Book returned successfully';
                        if (response.data && response.data.fine_amount > 0) {
                            message += ' Fine: ' + Number(response.data.fine_amount).toLocaleString() + ' ကျပ်';
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Returned!',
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

        // RESET BUTTON
        $('button[type="reset"]').on('click', function(e) {
            e.preventDefault();
            $('#barcodeScanner').val('');
            $('#barcodeStatus').html('');
            $('#borrowSelect').val('');
            $('#borrowId').val('');
            $('#borrowInfo').hide();
            $('#fineInfo').hide();
            $('#overdueAlert').remove();
            $('textarea[name="notes"]').val('');
            $('input[name="return_date"]').val('<?php echo date("Y-m-d"); ?>');
            $('#barcodeScanner').focus();
        });

        // LOAD INITIAL BORROWING IF ID EXISTS
        <?php if ($borrowing): ?>
            $('#borrowSelect').val(<?php echo (int)$borrowing['id']; ?>).trigger('change');
        <?php endif; ?>
    });

    // ============================================
    // SEARCH BY BARCODE
    // ============================================
    function searchByBarcode(scannedCode = null) {
        const barcode = (scannedCode !== null ? scannedCode : $('#barcodeScanner').val()).trim();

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

        $('#barcodeStatus').html(`
            <div class="alert alert-info py-2 mb-0">
                <i class="fas fa-spinner fa-spin me-1"></i>
                Searching for barcode: <strong>${barcode}</strong>
            </div>
        `);

        $.ajax({
            url: APP_URL + '/api/borrow/search-by-barcode.php',
            method: 'GET',
            data: { barcode: barcode },
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                if (response.success && response.data) {
                    const record = response.data;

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

                    $('#borrowSelect').val(record.id).trigger('change');
                    $('#barcodeScanner').val('').focus();
                } else {
                    if (scannerInstance) {
                        scannerInstance.error('Barcode not found');
                    }
                    $('#barcodeStatus').html(`
                        <div class="alert alert-danger py-2 mb-0">
                            <i class="fas fa-exclamation-circle me-1"></i>
                            <strong>Not Found:</strong>
                            No active borrowing found for barcode: <code>${barcode}</code>
                        </div>
                    `);
                    $('#barcodeScanner').addClass('is-invalid');
                    setTimeout(() => $('#barcodeScanner').removeClass('is-invalid'), 3000);
                    $('#barcodeScanner').val('').focus();
                }
            },
            error: function() {
                if (scannerInstance) {
                    scannerInstance.error('Search request failed');
                }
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
    }

    // ============================================
    // LOAD BORROWING INFO (CALCULATED BY TODAY)
    // ============================================
    function loadBorrowingInfo(id) {
        $.ajax({
            url: APP_URL + '/api/borrow/index.php?id=' + id,
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    const data = response.data;
                    const overdue = data.due_date && isOverdue(data.due_date);
                    const daysLeft = data.due_date ? getDaysLeft(data.due_date) : 0;
                    const overDays = data.due_date ? daysOverdue(data.due_date) : 0;

                    $('#infoBook').text(data.book_title || '-');
                    $('#infoCopy').text(data.copy_number || data.copy_barcode || '-');
                    $('#infoMember').text(data.member_name || '-');
                    $('#infoBorrowDate').text(data.borrow_date ? formatDate(data.borrow_date) : '-');
                    $('#infoDueDate').text(data.due_date ? formatDate(data.due_date) : '-');

                    if (!data.due_date) {
                        $('#infoDaysLeft').html('-');
                    } else if (overdue) {
                        $('#infoDaysLeft').html(`
                            <span class="text-danger fw-bold">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                ${overDays} days overdue
                            </span>
                        `);
                    } else if (daysLeft === 0) {
                        $('#infoDaysLeft').html(`
                            <span class="text-danger fw-bold">
                                <i class="fas fa-clock me-1"></i>
                                Due Today
                            </span>
                        `);
                    } else if (daysLeft <= 3) {
                        $('#infoDaysLeft').html(`
                            <span class="text-warning fw-bold">
                                <i class="fas fa-clock me-1"></i>
                                ${daysLeft} days left
                            </span>
                        `);
                    } else {
                        $('#infoDaysLeft').html(`
                            <span class="text-success">
                                ${daysLeft} days left
                            </span>
                        `);
                    }

                    if (overdue && (data.status === 'borrowed' || data.status === 'renewed')) {
                        $('#infoStatus').html(`<span class="badge bg-danger">Overdue</span>`);
                    } else {
                        $('#infoStatus').html(getStatusBadgeHtml(data.status, data.due_date));
                    }

                    $('#borrowInfo').show();

                    // Overdue & Fine calculation based on TODAY
                    if (overdue) {
                        const fine = calculateFineByToday(data.due_date);
                        const fineFormatted = fine.toLocaleString() + ' ကျပ်';

                        $('#fineInfo').show();
                        $('#fineAmount').text(fineFormatted);

                        if ($('#overdueAlert').length === 0) {
                            $('#borrowInfo').append(`
                                <div id="overdueAlert" class="alert alert-danger alert-permanent mt-2 mb-0">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    This book is <strong>${overDays} days overdue</strong> as of today. Fine: (<strong>${fineFormatted}</strong>).
                                </div>
                            `);
                        } else {
                            $('#overdueAlert').html(`
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                This book is <strong>${overDays} days overdue</strong> as of today. Fine: (<strong>${fineFormatted}</strong>).
                            `);
                        }
                    } else {
                        $('#fineInfo').hide();
                        $('#overdueAlert').remove();
                    }
                }
            },
            error: function(xhr) {
                console.error('Error loading borrow info:', xhr);
            }
        });
    }

    // ============================================
    // DATE & FINE HELPER FUNCTIONS (TODAY-BASED)
    // ============================================
    function parseDateOnly(dateStr) {
        if (!dateStr) return null;
        const datePart = String(dateStr).split(' ')[0].split('T')[0];
        const parts = datePart.split('-');
        if (parts.length !== 3) {
            const d = new Date(dateStr);
            return isNaN(d) ? null : new Date(d.getFullYear(), d.getMonth(), d.getDate());
        }
        return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    }

    function getTodayDateOnly() {
        const now = new Date();
        return new Date(now.getFullYear(), now.getMonth(), now.getDate());
    }

    function formatDate(dateStr) {
        const d = parseDateOnly(dateStr);
        if (!d) return '-';
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    // Positive = days remaining, 0 = due today, Negative = days overdue
    function getDaysLeft(dueDate) {
        const due = parseDateOnly(dueDate);
        if (!due) return 0;
        const today = getTodayDateOnly();
        return Math.round((due - today) / (1000 * 60 * 60 * 24));
    }

    function isOverdue(dueDate) {
        return getDaysLeft(dueDate) < 0;
    }

    function daysOverdue(dueDate) {
        const daysLeft = getDaysLeft(dueDate);
        return daysLeft < 0 ? Math.abs(daysLeft) : 0;
    }

    function calculateFineByToday(dueDate) {
        if (!isOverdue(dueDate)) return 0;
        const overDays = daysOverdue(dueDate);
        const chargeableDays = Math.max(0, overDays - GRACE_PERIOD);
        let fine = chargeableDays * FINE_PER_DAY;
        if (MAX_FINE_AMOUNT > 0 && fine > MAX_FINE_AMOUNT) {
            fine = MAX_FINE_AMOUNT;
        }
        return fine;
    }

    function getStatusBadgeHtml(status, dueDate = null) {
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
        const label = status ? (status.charAt(0).toUpperCase() + status.slice(1)) : 'Unknown';
        return `<span class="badge bg-${color}">${label}</span>`;
    }

    // F2 to scan
    document.addEventListener('keydown', function(e) {
        if (e.key === 'F2') {
            e.preventDefault();
            $('#barcodeScanner').focus();
            Swal.fire({
                icon: 'info',
                title: 'Scan Mode',
                text: 'Scan book barcode to return',
                timer: 1000,
                showConfirmButton: false
            });
        }
    });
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
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>