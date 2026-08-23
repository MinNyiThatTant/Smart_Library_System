<?php
/**
 * Return Book View
 */
$page_title = 'Return Book';
$active_page = 'borrow';

require_once __DIR__ . '/../../includes/auth.php';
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
    <h1 class="h3 mb-0 text-gray-800">Return Book</h1>
    <a href="<?php echo APP_URL; ?>/views/borrow/" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Borrowings
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Process Book Return</h6>
    </div>
    <div class="card-body">
        <!-- Barcode Scanner Section -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <i class="fas fa-barcode me-2"></i>
                    <strong>Barcode Scanner:</strong> Scan the book barcode to auto-fill return information.
                    <div class="mt-2">
                        <input type="text" class="form-control" id="barcodeScanner" placeholder="Scan book barcode here..." autofocus>
                    </div>
                </div>
            </div>
        </div>

        <form id="returnForm" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="borrow_id" id="borrowId" value="<?php echo $borrowing['id'] ?? ''; ?>">

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Borrowing Record</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Select Borrowing</label>
                                <select class="form-select" name="borrow_id_select" id="borrowSelect">
                                    <option value="">Select a borrowing record...</option>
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
                                        <p id="infoBook"><?php echo $borrowing ? htmlspecialchars($borrowing['book_title']) : '-'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Copy:</strong>
                                        <p id="infoCopy"><?php echo $borrowing ? htmlspecialchars($borrowing['copy_number']) : '-'; ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Member:</strong>
                                        <p id="infoMember"><?php echo $borrowing ? htmlspecialchars($borrowing['member_name']) : '-'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Due Date:</strong>
                                        <p id="infoDueDate"><?php echo $borrowing ? date('M d, Y', strtotime($borrowing['due_date'])) : '-'; ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <strong>Status:</strong>
                                        <p id="infoStatus"><?php echo $borrowing ? getStatusBadge($borrowing['status']) : '-'; ?></p>
                                    </div>
                                </div>
                                <?php if ($borrowing && isOverdue($borrowing['due_date'])): ?>
                                    <div class="alert alert-danger">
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
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Return Details</h6>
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
                                <textarea class="form-control" name="notes" rows="3" placeholder="Any notes about the return..."></textarea>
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

            <div class="text-end mt-4">
                <button type="reset" class="btn btn-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-undo me-2"></i>Return Book
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Barcode scanner
    $('#barcodeScanner').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const barcode = $(this).val().trim();
            if (barcode) {
                searchBorrowingByBarcode(barcode);
                $(this).val('');
            }
        }
    });

    function searchBorrowingByBarcode(barcode) {
        $.ajax({
            url: APP_URL + '/api/borrow/search',
            method: 'GET',
            data: { barcode: barcode },
            success: function(response) {
                if (response.success) {
                    const record = response.data;
                    $('#borrowSelect').val(record.id).trigger('change');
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
                        text: 'No active borrowing found for this barcode'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to search borrowing'
                });
            }
        });
    }

    // Borrow selection
    $('#borrowSelect').change(function() {
        const id = $(this).val();
        if (id) {
            $('#borrowId').val(id);
            $.ajax({
                url: APP_URL + '/api/borrow/' + id,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        $('#infoBook').text(data.book_title);
                        $('#infoCopy').text(data.copy_number || 'N/A');
                        $('#infoMember').text(data.member_name);
                        $('#infoDueDate').text(formatDate(data.due_date));
                        $('#infoStatus').html(getStatusBadgeHtml(data.status));
                        $('#borrowInfo').show();

                        // Check for overdue
                        if (data.due_date && new Date(data.due_date) < new Date()) {
                            const days = daysOverdue(data.due_date);
                            const fine = days * 1.00; // $1 per day
                            $('#fineInfo').show();
                            $('#fineAmount').text('$' + fine.toFixed(2));
                        } else {
                            $('#fineInfo').hide();
                        }
                    }
                }
            });
        } else {
            $('#borrowInfo').hide();
            $('#fineInfo').hide();
        }
    });

    function formatDate(dateStr) {
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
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
            'damaged': 'danger'
        };
        const color = colors[status] || 'secondary';
        return `<span class="badge bg-${color}">${status.charAt(0).toUpperCase() + status.slice(1)}</span>`;
    }

    // Form submission
    $('#returnForm').submit(function(e) {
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

        Swal.fire({
            title: 'Processing Return...',
            text: 'Please wait while we process the return.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: APP_URL + '/api/borrow/' + id + '/return',
            method: 'PUT',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            success: function(response) {
                if (response.success) {
                    let message = response.message;
                    if (response.data && response.data.fine_amount > 0) {
                        message += ' Fine: $' + response.data.fine_amount.toFixed(2);
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Returned!',
                        text: message,
                        timer: 3000,
                        showConfirmButton: true
                    }).then(() => {
                        window.location.href = APP_URL + '/views/borrow/';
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
                let message = 'Failed to return book';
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