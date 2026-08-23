<?php
/**
 * Issue Book View
 */
$page_title = 'Issue Book';
$active_page = 'borrow';
$breadcrumb = [
    ['label' => 'Borrowing', 'url' => APP_URL . '/views/borrow/index.php'],
    ['label' => 'Issue Book']
];

ob_start();
?>

<div class="card shadow">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-hand-holding me-2"></i>Issue Book
        </h6>
    </div>
    <div class="card-body">
        <form method="POST" action="<?php echo APP_URL; ?>/api/borrow" id="issueForm">
            <?php echo csrf_field(); ?>
            
            <!-- RFID/Barcode Scanner Section -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Quick Scan:</strong> Scan Member RFID card and Book Barcode to auto-fill fields.
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Member Information -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-user me-2"></i>Member Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">RFID / Membership Number</label>
                                <div class="input-group">
                                    <input type="text" id="memberScan" class="form-control" 
                                           placeholder="Scan RFID or enter membership number">
                                    <button class="btn btn-primary" type="button" onclick="scanMember()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Member</label>
                                <select name="member_id" id="memberSelect" class="form-select" required>
                                    <option value="">Select Member</option>
                                    <?php foreach ($members as $member): ?>
                                        <option value="<?php echo $member['id']; ?>">
                                            <?php echo htmlspecialchars($member['full_name']); ?> 
                                            (<?php echo $member['membership_number']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="memberInfo" style="display:none;" class="mt-3">
                                <div class="alert alert-light border">
                                    <div class="row">
                                        <div class="col-6"><strong>Name:</strong> <span id="memberName"></span></div>
                                        <div class="col-6"><strong>Membership:</strong> <span id="memberNumber"></span></div>
                                        <div class="col-6"><strong>Type:</strong> <span id="memberType"></span></div>
                                        <div class="col-6"><strong>Borrowed:</strong> <span id="memberBorrowed"></span></div>
                                        <div class="col-12 mt-2">
                                            <strong>Status:</strong> 
                                            <span id="memberStatus" class="badge bg-success">Can Borrow</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Book Information -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-book me-2"></i>Book Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Barcode / ISBN</label>
                                <div class="input-group">
                                    <input type="text" id="bookScan" class="form-control" 
                                           placeholder="Scan barcode or enter ISBN">
                                    <button class="btn btn-primary" type="button" onclick="scanBook()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Book</label>
                                <select name="book_id" id="bookSelect" class="form-select" required>
                                    <option value="">Select Book</option>
                                    <?php foreach ($books as $book): ?>
                                        <option value="<?php echo $book['id']; ?>">
                                            <?php echo htmlspecialchars($book['title']); ?> 
                                            (<?php echo $book['available_copies']; ?> available)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Copy</label>
                                <select name="copy_id" id="copySelect" class="form-select" required>
                                    <option value="">Select Copy</option>
                                </select>
                            </div>

                            <div id="bookInfo" style="display:none;" class="mt-3">
                                <div class="alert alert-light border">
                                    <div class="row">
                                        <div class="col-6"><strong>Title:</strong> <span id="bookTitle"></span></div>
                                        <div class="col-6"><strong>Author:</strong> <span id="bookAuthor"></span></div>
                                        <div class="col-6"><strong>ISBN:</strong> <span id="bookISBN"></span></div>
                                        <div class="col-6"><strong>Available:</strong> <span id="bookAvailable"></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-hand-holding me-2"></i>Issue Book
                </button>
                <a href="<?php echo APP_URL; ?>/views/borrow/index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Borrowing List
                </a>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Load copies when book is selected
    $('#bookSelect').on('change', function() {
        const bookId = $(this).val();
        if (bookId) {
            $.ajax({
                url: APP_URL + '/api/borrow/copies',
                data: { book_id: bookId },
                success: function(response) {
                    const copySelect = $('#copySelect');
                    copySelect.empty();
                    copySelect.append('<option value="">Select Copy</option>');
                    
                    if (response.success && response.data) {
                        response.data.forEach(function(copy) {
                            copySelect.append(
                                `<option value="${copy.id}">${copy.copy_number} - ${copy.barcode}</option>`
                            );
                        });
                    }
                }
            });
        }
    });

    // Load member info
    $('#memberSelect').on('change', function() {
        const memberId = $(this).val();
        if (memberId) {
            loadMemberInfo(memberId);
        } else {
            $('#memberInfo').hide();
        }
    });
});

function scanMember() {
    const input = $('#memberScan').val().trim();
    if (!input) {
        Swal.fire('Error', 'Please enter or scan RFID/membership number', 'error');
        return;
    }

    $.ajax({
        url: APP_URL + '/api/borrow/member',
        data: { rfid: input },
        success: function(response) {
            if (response.success && response.data) {
                const member = response.data.member;
                $('#memberSelect').val(member.id).trigger('change');
                $('#memberScan').val('');
                displayMemberInfo(member, response.data);
            } else {
                Swal.fire('Not Found', 'Member not found', 'warning');
            }
        },
        error: function() {
            Swal.fire('Error', 'Failed to find member', 'error');
        }
    });
}

function scanBook() {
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
                // Try ISBN search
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

function loadMemberInfo(memberId) {
    $.ajax({
        url: APP_URL + '/api/borrow/member',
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
    $('#memberName').text(member.full_name);
    $('#memberNumber').text(member.membership_number);
    $('#memberType').text(member.membership_type);
    $('#memberBorrowed').text(`${member.current_borrowed || 0} / ${member.borrow_limit || 5}`);
    
    const canBorrow = data.can_borrow !== undefined ? data.can_borrow : true;
    const status = $('#memberStatus');
    if (canBorrow) {
        status.text('Can Borrow').removeClass('bg-danger bg-warning').addClass('bg-success');
    } else if (member.outstanding_fines > 0) {
        status.text('Has Outstanding Fines').removeClass('bg-success').addClass('bg-danger');
    } else {
        status.text('Cannot Borrow').removeClass('bg-success').addClass('bg-danger');
    }
}

function displayBookInfo(book) {
    $('#bookInfo').show();
    $('#bookTitle').text(book.title);
    $('#bookAuthor').text(book.author_name || 'Unknown');
    $('#bookISBN').text(book.isbn || '-');
    $('#bookAvailable').text(book.available_copies || 0);
}

// Form submission
$('#issueForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = $(this).serialize();
    
    $.ajax({
        url: $(this).attr('action'),
        method: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Book Issued!',
                    text: 'Book has been issued successfully.',
                    timer: 2000,
                    showConfirmButton: true
                }).then(() => {
                    window.location.href = APP_URL + '/views/borrow/index.php';
                });
            } else {
                Swal.fire('Error', response.message || 'Failed to issue book', 'error');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            Swal.fire('Error', response?.message || 'An error occurred', 'error');
        }
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>