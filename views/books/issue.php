<?php
/**
 * Issue Book - Simple & Fast
 */

// ✅ Start with absolute path from root
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Member.php';

$page_title = 'Issue Book';
$active_page = 'borrow';

// ✅ Check login
require_login();

// ✅ Check permission
if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'Access Denied. Only librarians can issue books.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$borrowModel = new Borrow();
$bookModel = new Book();
$memberModel = new Member();

// Get available books for dropdown
$books = $bookModel->getAll(null, null, ['status' => 'available']);
$members = $memberModel->getAll();

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-hand-holding me-2"></i>Issue Book
    </h1>
    <a href="<?php echo APP_URL; ?>/views/borrow/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-rfid me-2"></i>Scan or Enter Details
        </h6>
    </div>
    <div class="card-body">
        <form id="issueForm" method="POST">
            <?php echo csrf_field(); ?>
            
            <div class="row">
                <!-- Member Section -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-user me-2"></i>Member</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label">RFID / Member ID</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="memberScan" 
                                           placeholder="Scan RFID or enter member ID" autofocus>
                                    <button class="btn btn-primary" type="button" onclick="findMember()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <label class="form-label">Or Select Member</label>
                                <select class="form-select" name="member_id" id="memberSelect">
                                    <option value="">-- Select Member --</option>
                                    <?php foreach ($members as $member): ?>
                                        <option value="<?php echo $member['id']; ?>">
                                            <?php echo htmlspecialchars($member['full_name']); ?> 
                                            (<?php echo htmlspecialchars($member['membership_number']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="memberInfo" style="display:none;">
                                <div class="alert alert-info p-2 mt-2">
                                    <div class="row small">
                                        <div class="col-6"><strong>Name:</strong> <span id="dispName">-</span></div>
                                        <div class="col-6"><strong>Membership:</strong> <span id="dispMembership">-</span></div>
                                        <div class="col-6"><strong>Type:</strong> <span id="dispType">-</span></div>
                                        <div class="col-6"><strong>Borrowed:</strong> <span id="dispBorrowed">-</span></div>
                                        <div class="col-12 mt-1">
                                            <span id="dispStatus" class="badge bg-success">Can Borrow</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Book Section -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-book me-2"></i>Book</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label">Barcode / ISBN</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="bookScan" 
                                           placeholder="Scan barcode or enter ISBN">
                                    <button class="btn btn-primary" type="button" onclick="findBook()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <label class="form-label">Or Select Book</label>
                                <select class="form-select" name="book_id" id="bookSelect">
                                    <option value="">-- Select Book --</option>
                                    <?php foreach ($books as $book): ?>
                                        <option value="<?php echo $book['id']; ?>">
                                            <?php echo htmlspecialchars($book['title']); ?> 
                                            (<?php echo $book['available_copies']; ?> available)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="bookInfo" style="display:none;">
                                <div class="alert alert-success p-2 mt-2">
                                    <div class="row small">
                                        <div class="col-6"><strong>Title:</strong> <span id="dispBookTitle">-</span></div>
                                        <div class="col-6"><strong>Author:</strong> <span id="dispBookAuthor">-</span></div>
                                        <div class="col-6"><strong>ISBN:</strong> <span id="dispBookIsbn">-</span></div>
                                        <div class="col-6"><strong>Available:</strong> <span id="dispBookAvailable">-</span></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <label class="form-label">Select Copy</label>
                                <select class="form-select" name="copy_id" id="copySelect">
                                    <option value="">-- Select Copy --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mb-2">
                <label class="form-label">Notes (Optional)</label>
                <textarea class="form-control" name="notes" rows="1" placeholder="Any notes..."></textarea>
            </div>
            
            <div class="text-end">
                <button type="reset" class="btn btn-secondary me-2">
                    <i class="fas fa-undo me-1"></i>Reset
                </button>
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-hand-holding me-2"></i>Issue Book
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// ============================================
// ✅ Use PHP constants in JavaScript
// ============================================
const APP_URL = '<?php echo APP_URL; ?>';
const CSRF_TOKEN = '<?php echo csrf_token(); ?>';

$(document).ready(function() {
    // Enter key for member scan
    $('#memberScan').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            findMember();
        }
    });
    
    $('#bookScan').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            findBook();
        }
    });
    
    $('#memberSelect').on('change', function() {
        const id = $(this).val();
        if (id) {
            loadMemberInfo(id);
        } else {
            $('#memberInfo').hide();
        }
    });
    
    $('#bookSelect').on('change', function() {
        const id = $(this).val();
        if (id) {
            loadBookInfo(id);
        } else {
            $('#bookInfo').hide();
            $('#copySelect').html('<option value="">-- Select Copy --</option>');
        }
    });
});

// ============================================
// ✅ Find Member
// ============================================
function findMember() {
    const input = $('#memberScan').val().trim();
    if (!input) {
        Swal.fire('Error', 'Please enter or scan RFID/Member ID', 'error');
        return;
    }
    
    $.ajax({
        url: APP_URL + '/api/borrow/member-info',
        data: { rfid: input },
        success: function(response) {
            if (response.success && response.data) {
                const data = response.data;
                const member = data.member;
                $('#memberSelect').val(member.id).trigger('change');
                $('#memberScan').val('');
                displayMemberInfo(member, data);
            } else {
                $.ajax({
                    url: APP_URL + '/api/borrow/member-info',
                    data: { member_id: input },
                    success: function(resp) {
                        if (resp.success && resp.data) {
                            const data = resp.data;
                            const member = data.member;
                            $('#memberSelect').val(member.id).trigger('change');
                            $('#memberScan').val('');
                            displayMemberInfo(member, data);
                        } else {
                            Swal.fire('Not Found', 'Member not found', 'warning');
                        }
                    }
                });
            }
        },
        error: function() {
            Swal.fire('Error', 'Failed to find member', 'error');
        }
    });
}

// ============================================
// ✅ Find Book
// ============================================
function findBook() {
    const input = $('#bookScan').val().trim();
    if (!input) {
        Swal.fire('Error', 'Please enter or scan barcode/ISBN', 'error');
        return;
    }
    
    $.ajax({
        url: APP_URL + '/api/books/barcode',
        data: { barcode: input },
        success: function(response) {
            if (response.success && response.data) {
                const book = response.data;
                $('#bookSelect').val(book.id).trigger('change');
                $('#bookScan').val('');
                displayBookInfo(book);
            } else {
                $.ajax({
                    url: APP_URL + '/api/books/isbn',
                    data: { isbn: input },
                    success: function(resp) {
                        if (resp.success && resp.data) {
                            const book = resp.data;
                            $('#bookSelect').val(book.id).trigger('change');
                            $('#bookScan').val('');
                            displayBookInfo(book);
                        } else {
                            Swal.fire('Not Found', 'Book not found', 'warning');
                        }
                    }
                });
            }
        },
        error: function() {
            Swal.fire('Error', 'Failed to find book', 'error');
        }
    });
}

// ============================================
// ✅ Display Functions
// ============================================
function loadMemberInfo(memberId) {
    $.ajax({
        url: APP_URL + '/api/borrow/member-info',
        data: { member_id: memberId },
        success: function(response) {
            if (response.success && response.data) {
                displayMemberInfo(response.data.member, response.data);
            }
        }
    });
}

function displayMemberInfo(member, data) {
    $('#memberInfo').show();
    $('#dispName').text(member.full_name);
    $('#dispMembership').text(member.membership_number);
    $('#dispType').text(member.membership_type);
    $('#dispBorrowed').text((member.current_borrowed || 0) + ' / ' + (member.borrow_limit || 5));
    
    const canBorrow = data.can_borrow !== undefined ? data.can_borrow : true;
    const status = $('#dispStatus');
    if (canBorrow) {
        status.text('✅ Can Borrow').removeClass('bg-danger bg-warning').addClass('bg-success');
    } else if (member.outstanding_fines > 0) {
        status.text('⚠️ Has Fines').removeClass('bg-success').addClass('bg-warning');
    } else {
        status.text('❌ Cannot Borrow').removeClass('bg-success').addClass('bg-danger');
    }
}

function loadBookInfo(bookId) {
    $.ajax({
        url: APP_URL + '/api/books/' + bookId,
        success: function(response) {
            if (response.success && response.data) {
                displayBookInfo(response.data);
            }
        }
    });
}

function displayBookInfo(book) {
    $('#bookInfo').show();
    $('#dispBookTitle').text(book.title);
    $('#dispBookAuthor').text(book.author_name || 'Unknown');
    $('#dispBookIsbn').text(book.isbn || '-');
    $('#dispBookAvailable').text(book.available_copies || 0);
    loadAvailableCopies(book.id);
}

function loadAvailableCopies(bookId) {
    $.ajax({
        url: APP_URL + '/api/borrow/available-copies',
        data: { book_id: bookId },
        success: function(response) {
            if (response.success && response.data) {
                const copies = response.data;
                const select = $('#copySelect');
                select.html('<option value="">-- Select Copy --</option>');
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

// ============================================
// ✅ Form Submit
// ============================================
$('#issueForm').on('submit', function(e) {
    e.preventDefault();
    
    const memberId = $('#memberSelect').val();
    const bookId = $('#bookSelect').val();
    const copyId = $('#copySelect').val();
    
    if (!memberId) {
        Swal.fire('Error', 'Please select a member', 'error');
        $('#memberSelect').focus();
        return;
    }
    if (!bookId) {
        Swal.fire('Error', 'Please select a book', 'error');
        $('#bookSelect').focus();
        return;
    }
    if (!copyId) {
        Swal.fire('Error', 'Please select a copy', 'error');
        $('#copySelect').focus();
        return;
    }
    
    Swal.fire({
        title: 'Issuing Book...',
        text: 'Please wait...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });
    
    $.ajax({
        url: APP_URL + '/api/borrow',
        method: 'POST',
        data: $(this).serialize(),
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: '✅ Book Issued!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = APP_URL + '/views/borrow/index.php';
                });
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: response.message });
            }
        },
        error: function(xhr) {
            let message = 'Failed to issue book';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }
            Swal.fire({ icon: 'error', title: 'Error', text: message });
        }
    });
});

// Reset
$('button[type="reset"]').on('click', function(e) {
    e.preventDefault();
    $('#memberScan').val('');
    $('#memberSelect').val('');
    $('#memberInfo').hide();
    $('#bookScan').val('');
    $('#bookSelect').val('');
    $('#bookInfo').hide();
    $('#copySelect').html('<option value="">-- Select Copy --</option>');
    $('textarea[name="notes"]').val('');
    $('#memberScan').focus();
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>