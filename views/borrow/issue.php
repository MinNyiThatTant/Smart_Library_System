<?php
$page_title = 'Issue Book';
$active_page = 'borrow';
require_once __DIR__ . '/../includes/auth.php';
require_role('librarian');

$memberModel = new Member();
$bookModel = new Book();

// Get members and books
$members = $memberModel->getAll();
$books = $bookModel->getAll(null, null, ['status' => 'available']);

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Issue Book</h1>
    <a href="<?= APP_URL ?>/views/borrow/" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Borrowings
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Issue Book to Member</h6>
    </div>
    <div class="card-body">
        <form id="issueForm" method="POST">
            <?= csrf_field() ?>
            
            <!-- RFID Scanner Section -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="alert alert-info">
                        <i class="fas fa-rfid me-2"></i>
                        <strong>RFID Scanner:</strong> Scan RFID card to auto-fill member information.
                        <div class="mt-2">
                            <input type="text" class="form-control" id="rfidScanner" placeholder="Scan RFID card here..." autofocus>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Member Section -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Member Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Select Member</label>
                                <select class="form-select" name="member_id" id="memberSelect" required>
                                    <option value="">Select a member...</option>
                                    <?php foreach ($members as $member): ?>
                                        <option value="<?= $member['id'] ?>" data-rfid="<?= escape($member['rfid_card_number']) ?>">
                                            <?= escape($member['full_name']) ?> (<?= escape($member['membership_number']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="memberInfo" style="display: none;">
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Name:</strong>
                                        <p id="memberName">-</p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Membership:</strong>
                                        <p id="memberMembership">-</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Department:</strong>
                                        <p id="memberDepartment">-</p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Borrow Limit:</strong>
                                        <p id="memberLimit">-</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Current Borrowed:</strong>
                                        <p id="memberBorrowed">-</p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Outstanding Fines:</strong>
                                        <p id="memberFines">-</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <strong>Can Borrow:</strong>
                                        <p id="memberCanBorrow"><span class="badge bg-success">Yes</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Book Section -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">Book Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Select Book</label>
                                <select class="form-select" name="book_id" id="bookSelect" required>
                                    <option value="">Select a book...</option>
                                    <?php foreach ($books as $book): ?>
                                        <option value="<?= $book['id'] ?>">
                                            <?= escape($book['title']) ?> (Available: <?= $book['available_copies'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="bookInfo" style="display: none;">
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>ISBN:</strong>
                                        <p id="bookIsbn">-</p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Barcode:</strong>
                                        <p id="bookBarcode">-</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Author:</strong>
                                        <p id="bookAuthor">-</p>
                                    </div>
                                    <div class="col-6">
                                        <strong>Available Copies:</strong>
                                        <p id="bookAvailable">-</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3 mt-3">
                                <label class="form-label">Select Copy</label>
                                <select class="form-select" name="copy_id" id="copySelect" required>
                                    <option value="">Select a copy...</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="2" placeholder="Additional notes..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-end mt-4">
                <button type="reset" class="btn btn-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-hand-holding me-2"></i>Issue Book
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // RFID Scanner
    let rfidBuffer = '';
    let rfidTimer = null;
    
    $('#rfidScanner').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const rfid = $(this).val().trim();
            if (rfid) {
                searchMemberByRFID(rfid);
                $(this).val('');
            }
        }
    });
    
    function searchMemberByRFID(rfid) {
        $.ajax({
            url: '<?= APP_URL ?>/api/borrow/member-info',
            method: 'GET',
            data: { rfid: rfid },
            success: function(response) {
                if (response.success) {
                    const member = response.data.member;
                    $('#memberSelect').val(member.id).trigger('change');
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Member Found!',
                        text: member.full_name,
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Member Not Found',
                        text: 'No member found with this RFID card'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to search member'
                });
            }
        });
    }
    
    // Member selection
    $('#memberSelect').change(function() {
        const memberId = $(this).val();
        if (memberId) {
            $.ajax({
                url: '<?= APP_URL ?>/api/borrow/member-info',
                method: 'GET',
                data: { member_id: memberId },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        const member = data.member;
                        
                        $('#memberName').text(member.full_name);
                        $('#memberMembership').text(member.membership_number);
                        $('#memberDepartment').text(member.department || 'N/A');
                        $('#memberLimit').text(member.borrow_limit);
                        $('#memberBorrowed').text(member.current_borrowed);
                        $('#memberFines').text(formatCurrency(member.outstanding_fines));
                        $('#memberCanBorrow').html(
                            data.can_borrow ? 
                            '<span class="badge bg-success">Yes</span>' : 
                            '<span class="badge bg-danger">No</span>'
                        );
                        $('#memberInfo').show();
                    }
                }
            });
        } else {
            $('#memberInfo').hide();
        }
    });
    
    // Book selection
    $('#bookSelect').change(function() {
        const bookId = $(this).val();
        if (bookId) {
            $.ajax({
                url: '<?= APP_URL ?>/api/books/' + bookId,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const book = response.data;
                        $('#bookIsbn').text(book.isbn || 'N/A');
                        $('#bookBarcode').text(book.barcode || 'N/A');
                        $('#bookAuthor').text(book.author_name || 'N/A');
                        $('#bookAvailable').text(book.available_copies);
                        $('#bookInfo').show();
                        
                        // Load available copies
                        loadAvailableCopies(bookId);
                    }
                }
            });
        } else {
            $('#bookInfo').hide();
            $('#copySelect').html('<option value="">Select a copy...</option>');
        }
    });
    
    function loadAvailableCopies(bookId) {
        $.ajax({
            url: '<?= APP_URL ?>/api/borrow/available-copies',
            method: 'GET',
            data: { book_id: bookId },
            success: function(response) {
                if (response.success) {
                    const copies = response.data;
                    const select = $('#copySelect');
                    select.html('<option value="">Select a copy...</option>');
                    
                    if (copies.length === 0) {
                        select.append('<option value="" disabled>No available copies</option>');
                    } else {
                        copies.forEach(function(copy) {
                            select.append(`<option value="${copy.id}">${copy.copy_number} - ${copy.barcode}</option>`);
                        });
                    }
                }
            }
        });
    }
    
    // Form submission
    $('#issueForm').submit(function(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        
        Swal.fire({
            title: 'Issuing Book...',
            text: 'Please wait while we process the transaction.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: '<?= APP_URL ?>/api/borrow',
            method: 'POST',
            data: formData,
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
                        window.location.href = '<?= APP_URL ?>/views/borrow/';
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
                let message = 'Failed to issue book';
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