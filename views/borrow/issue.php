<?php
/**
 * Issue Book - Simple & Fast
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

$page_title = 'Issue Book';
$active_page = 'borrow';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    $_SESSION['flash_error'] = 'Access Denied. Only librarians can issue books.';
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$borrowModel = new Borrow();
$bookModel = new Book();
$memberModel = new Member();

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
                <!-- MEMBER SECTION -->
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
                                        placeholder="Scan RFID or enter member ID">
                                    <button class="btn btn-primary" type="button" onclick="findMember()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label">Search Member</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="memberSearch"
                                        placeholder="Search by name, email, or membership number..."
                                        autocomplete="off">
                                    <button class="btn btn-info" type="button" onclick="searchMembers()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    <button class="btn btn-secondary" type="button" onclick="clearMemberSearch()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div id="memberSearchResults" class="list-group mt-1" style="display:none; max-height:200px; overflow-y:auto;">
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

                <!-- BOOK SECTION -->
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
                                <label class="form-label">Search Book</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="bookSearch"
                                        placeholder="Search by title, ISBN, or barcode..."
                                        autocomplete="off">
                                    <button class="btn btn-info" type="button" onclick="searchBooks()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    <button class="btn btn-secondary" type="button" onclick="clearBookSearch()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div id="bookSearchResults" class="list-group mt-1" style="display:none; max-height:200px; overflow-y:auto;">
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
    // ✅ API ENDPOINTS — .php တိုက်ရိုက်
    // ============================================
    const API = {
        memberInfo:     APP_URL + '/api/borrow/member-info.php',
        membersSearch:  APP_URL + '/api/members/search.php',
        bookInfo:       APP_URL + '/api/books/index.php',
        booksSearch:    APP_URL + '/api/books/search.php',
        bookBarcode:    APP_URL + '/api/books/barcode.php',
        bookIsbn:       APP_URL + '/api/books/isbn.php',
        availableCopies: APP_URL + '/api/borrow/available-copies.php',
        issueBook:      APP_URL + '/api/borrow/index.php'
    };

    console.log('✅ APP_URL:', APP_URL);
    console.log('✅ CSRF_TOKEN:', CSRF_TOKEN);
    console.log('✅ API endpoints:', API);

    // Ignore browser extension errors
    (function() {
        const originalError = window.onerror;
        window.onerror = function(message, source, lineno, colno, error) {
            if (message && (
                    message.includes('Could not establish connection') ||
                    message.includes('Receiving end does not exist') ||
                    message.includes('message channel closed')
                )) {
                console.warn('⚠️ Browser extension error ignored:', message);
                return true;
            }
            if (originalError) return originalError(message, source, lineno, colno, error);
            return false;
        };
        window.addEventListener('unhandledrejection', function(e) {
            if (e.reason && e.reason.message && (
                    e.reason.message.includes('Could not establish connection') ||
                    e.reason.message.includes('Receiving end does not exist')
                )) {
                console.warn('⚠️ Unhandled rejection ignored:', e.reason.message);
                e.preventDefault();
                return true;
            }
        });
    })();

    // ============================================
    // ✅ GLOBAL VARIABLES
    // ============================================
    let searchTimer;
    let selectedIndex = -1;
    let bookSelectedIndex = -1;

    $(document).ready(function() {
        // ENTER KEY HANDLERS
        $('#memberScan').on('keypress', function(e) {
            if (e.which === 13) { e.preventDefault(); findMember(); }
        });
        $('#memberSearch').on('keypress', function(e) {
            if (e.which === 13) { e.preventDefault(); searchMembers(); }
        });
        $('#bookScan').on('keypress', function(e) {
            if (e.which === 13) { e.preventDefault(); findBook(); }
        });
        $('#bookSearch').on('keypress', function(e) {
            if (e.which === 13) { e.preventDefault(); searchBooks(); }
        });

        // AUTO-SEARCH ON TYPING (Member)
        $('#memberSearch').on('input', function() {
            clearTimeout(searchTimer);
            const query = $(this).val().trim();
            if (query.length < 2) { $('#memberSearchResults').hide(); return; }
            searchTimer = setTimeout(searchMembers, 500);
        });

        // AUTO-SEARCH ON TYPING (Book)
        $('#bookSearch').on('input', function() {
            clearTimeout(searchTimer);
            const query = $(this).val().trim();
            if (query.length < 2) { $('#bookSearchResults').hide(); return; }
            searchTimer = setTimeout(searchBooks, 500);
        });

        // KEYBOARD NAVIGATION (Member)
        $('#memberSearch').on('keydown', function(e) {
            const results = $('#memberSearchResults .list-group-item-action');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = Math.min(selectedIndex + 1, results.length - 1);
                highlightResult(results);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = Math.max(selectedIndex - 1, -1);
                highlightResult(results);
            } else if (e.key === 'Enter' && selectedIndex >= 0) {
                e.preventDefault();
                if (results[selectedIndex]) results[selectedIndex].click();
            }
        });

        // KEYBOARD NAVIGATION (Book)
        $('#bookSearch').on('keydown', function(e) {
            const results = $('#bookSearchResults .list-group-item-action');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                bookSelectedIndex = Math.min(bookSelectedIndex + 1, results.length - 1);
                highlightBookResult(results);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                bookSelectedIndex = Math.max(bookSelectedIndex - 1, -1);
                highlightBookResult(results);
            } else if (e.key === 'Enter' && bookSelectedIndex >= 0) {
                e.preventDefault();
                if (results[bookSelectedIndex]) results[bookSelectedIndex].click();
            }
        });

        // MEMBER SELECT CHANGE
        $('#memberSelect').on('change', function() {
            const id = $(this).val();
            const selectedText = $(this).find('option:selected').text().trim();
            if (id) {
                loadMemberInfo(id);
                $('#memberSearch').val(selectedText);
            } else {
                $('#memberInfo').hide();
                $('#memberSearch').val('');
                $('.selected-member-badge').remove();
            }
        });

        // BOOK SELECT CHANGE
        $('#bookSelect').on('change', function() {
            const id = $(this).val();
            if (id) {
                $('#copySelect').html('<option value="">-- Loading copies... --</option>');
                $.ajax({
                    url: API.bookInfo + '?id=' + id,
                    success: function(response) {
                        if (response.success && response.data) {
                            const book = response.data;
                            $('#bookInfo').show();
                            $('#dispBookTitle').text(book.title);
                            $('#dispBookAuthor').text(book.author_name || 'Unknown');
                            $('#dispBookIsbn').text(book.isbn || '-');
                            $('#dispBookAvailable').text(book.available_copies || 0);
                            loadAvailableCopies(id);
                            $('#bookSearch').val(book.title);
                        }
                    },
                    error: function(xhr) {
                        console.error('❌ Book load error:', xhr);
                        $('#bookInfo').hide();
                        $('#copySelect').html('<option value="">-- Error loading book --</option>');
                    }
                });
            } else {
                $('#bookInfo').hide();
                $('#copySelect').html('<option value="">-- Select Copy --</option>');
                $('#bookSearch').val('');
                $('.selected-book-badge').remove();
            }
        });

        // CLOSE SEARCH RESULTS ON CLICK OUTSIDE
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#memberSearch').length && !$(e.target).closest('#memberSearchResults').length) {
                setTimeout(function() {
                    $('#memberSearchResults').hide();
                    selectedIndex = -1;
                }, 200);
            }
            if (!$(e.target).closest('#bookSearch').length && !$(e.target).closest('#bookSearchResults').length) {
                setTimeout(function() {
                    $('#bookSearchResults').hide();
                    bookSelectedIndex = -1;
                }, 200);
            }
        });

        // FORM SUBMIT
        $('#issueForm').on('submit', function(e) {
            e.preventDefault();

            const memberId = $('#memberSelect').val();
            const bookId = $('#bookSelect').val();
            const copyId = $('#copySelect').val();

            if (!memberId) {
                Swal.fire('Error', 'Please select a member', 'error');
                $('#memberSearch').focus();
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

            const formData = $(this).serialize();

            $.ajax({
                url: API.issueBook,
                method: 'POST',
                data: formData,
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                dataType: 'json',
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
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) message = response.message;
                    } catch (e) {}
                    Swal.fire({ icon: 'error', title: 'Error (' + xhr.status + ')', text: message });
                }
            });
        });

        // RESET
        $('button[type="reset"]').on('click', function(e) {
            e.preventDefault();
            $('#memberScan').val('');
            $('#memberSearch').val('');
            $('#memberSearchResults').hide();
            $('#memberSelect').val('');
            $('#memberInfo').hide();
            $('.selected-member-badge').remove();
            $('#bookScan').val('');
            $('#bookSearch').val('');
            $('#bookSearchResults').hide();
            $('#bookSelect').val('');
            $('#bookInfo').hide();
            $('.selected-book-badge').remove();
            $('#copySelect').html('<option value="">-- Select Copy --</option>');
            $('textarea[name="notes"]').val('');
            $('#memberScan').focus();
            selectedIndex = -1;
            bookSelectedIndex = -1;
        });
    });

    // ============================================
    // ✅ HIGHLIGHT RESULT (Member)
    // ============================================
    function highlightResult(results) {
        results.removeClass('active');
        if (selectedIndex >= 0 && selectedIndex < results.length) {
            $(results[selectedIndex]).addClass('active');
            const container = $('#memberSearchResults');
            const item = $(results[selectedIndex]);
            container.scrollTop(item.position().top - container.height() / 2);
        }
    }

    // ============================================
    // ✅ HIGHLIGHT RESULT (Book)
    // ============================================
    function highlightBookResult(results) {
        results.removeClass('active');
        if (bookSelectedIndex >= 0 && bookSelectedIndex < results.length) {
            $(results[bookSelectedIndex]).addClass('active');
            const container = $('#bookSearchResults');
            const item = $(results[bookSelectedIndex]);
            container.scrollTop(item.position().top - container.height() / 2);
        }
    }

    // ============================================
    // ✅ FIND MEMBER BY RFID / ID
    // ============================================
    function findMember() {
        const input = $('#memberScan').val().trim();
        if (!input) {
            Swal.fire('Error', 'Please enter or scan RFID/Member ID', 'error');
            return;
        }
        $.ajax({
            url: API.memberInfo,
            data: { rfid: input },
            success: function(response) {
                if (response.success && response.data) {
                    selectAndDisplayMember(response.data.member, response.data);
                    $('#memberScan').val('');
                } else {
                    $.ajax({
                        url: API.memberInfo,
                        data: { member_id: input },
                        success: function(resp) {
                            if (resp.success && resp.data) {
                                selectAndDisplayMember(resp.data.member, resp.data);
                                $('#memberScan').val('');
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
    // ✅ SEARCH MEMBERS
    // ============================================
    function searchMembers() {
        const query = $('#memberSearch').val().trim();
        if (!query) {
            Swal.fire('Error', 'Please enter a search term', 'error');
            return;
        }
        $('#memberSearchResults').show();
        $('#memberSearchResults').html('<div class="list-group-item">Searching...</div>');

        $.ajax({
            url: API.membersSearch,
            method: 'GET',
            data: { q: query },
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                if (response.success && response.data && response.data.length > 0) {
                    let html = '';
                    $.each(response.data, function(index, member) {
                        html += `
                        <a href="#" class="list-group-item list-group-item-action" 
                           onclick="selectMemberFromSearch(${member.id})">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${escapeHtml(member.full_name)}</strong>
                                    <br>
                                    <small>ID: ${member.id} | ${escapeHtml(member.membership_number)} | ${escapeHtml(member.email || '')}</small>
                                </div>
                                <span class="badge bg-primary">${escapeHtml(member.membership_type)}</span>
                            </div>
                        </a>`;
                    });
                    $('#memberSearchResults').html(html);
                    selectedIndex = -1;
                } else {
                    $('#memberSearchResults').html('<div class="list-group-item text-danger">No members found</div>');
                }
            },
            error: function() {
                $('#memberSearchResults').html('<div class="list-group-item text-danger">Error searching members</div>');
            }
        });
    }

    // ============================================
    // ✅ SELECT MEMBER FROM SEARCH
    // ============================================
    function selectMemberFromSearch(memberId) {
        Swal.fire({
            title: 'Loading...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        $.ajax({
            url: API.memberInfo,
            method: 'GET',
            data: { member_id: memberId },
            success: function(response) {
                Swal.close();
                if (response.success && response.data) {
                    selectAndDisplayMember(response.data.member, response.data);
                } else {
                    Swal.fire('Error', 'Failed to load member', 'error');
                }
            },
            error: function() {
                Swal.close();
                Swal.fire('Error', 'Failed to load member details', 'error');
            }
        });
    }

    // ============================================
    // ✅ SELECT AND DISPLAY MEMBER
    // ============================================
    function selectAndDisplayMember(member, data) {
        const memberId = member.id;
        let optionExists = false;
        let matchedOption = null;

        $('#memberSelect option').each(function() {
            if ($(this).val() == memberId) {
                optionExists = true;
                matchedOption = $(this);
                return false;
            }
        });

        if (!optionExists) {
            $('#memberSelect').append(
                $('<option></option>')
                .val(memberId)
                .text(member.full_name + ' (' + member.membership_number + ')')
            );
        } else {
            const expectedText = member.full_name + ' (' + member.membership_number + ')';
            if (matchedOption.text().trim() !== expectedText) {
                matchedOption.text(expectedText);
            }
        }

        $('#memberSelect').val(memberId);
        displayMemberInfo(member, data);
        $('#memberSearch').val(member.full_name);
        $('#memberSearchResults').hide();
        selectedIndex = -1;

        $('.selected-member-badge').remove();
        $('#memberSearch').after(`
            <span class="badge bg-success ms-2 selected-member-badge">
                ✓ Selected: ${member.full_name} (${member.membership_number})
            </span>
        `);
    }

    // ============================================
    // ✅ CLEAR MEMBER SEARCH
    // ============================================
    function clearMemberSearch() {
        $('#memberSearch').val('');
        $('#memberSearchResults').hide();
        $('.selected-member-badge').remove();
        selectedIndex = -1;
    }

    // ============================================
    // ✅ CLEAR BOOK SEARCH
    // ============================================
    function clearBookSearch() {
        $('#bookSearch').val('');
        $('#bookSearchResults').hide();
        $('.selected-book-badge').remove();
        bookSelectedIndex = -1;
    }

    // ============================================
    // ✅ FIND BOOK BY BARCODE / ISBN
    // ============================================
    function findBook() {
        const input = $('#bookScan').val().trim();
        if (!input) {
            Swal.fire('Error', 'Please enter or scan barcode/ISBN', 'error');
            return;
        }
        $.ajax({
            url: API.bookBarcode,
            data: { barcode: input },
            success: function(response) {
                if (response.success && response.data) {
                    selectAndDisplayBook(response.data);
                    $('#bookScan').val('');
                } else {
                    $.ajax({
                        url: API.bookIsbn,
                        data: { isbn: input },
                        success: function(resp) {
                            if (resp.success && resp.data) {
                                selectAndDisplayBook(resp.data);
                                $('#bookScan').val('');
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
    // ✅ SEARCH BOOKS
    // ============================================
    function searchBooks() {
        const query = $('#bookSearch').val().trim();
        if (!query) {
            Swal.fire('Error', 'Please enter a search term', 'error');
            return;
        }
        $('#bookSearchResults').show();
        $('#bookSearchResults').html('<div class="list-group-item">Searching...</div>');

        $.ajax({
            url: API.booksSearch,
            method: 'GET',
            data: { q: query },
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data && response.data.length > 0) {
                    let html = '';
                    $.each(response.data, function(index, book) {
                        html += `
                        <a href="#" class="list-group-item list-group-item-action" 
                           onclick="selectBookFromSearch(${book.id})">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${book.title}</strong>
                                    <br>
                                    <small>ISBN: ${book.isbn || 'N/A'} | ${book.author_name || 'Unknown Author'}</small>
                                </div>
                                <span class="badge bg-success">${book.available_copies || 0} available</span>
                            </div>
                        </a>`;
                    });
                    $('#bookSearchResults').html(html);
                    bookSelectedIndex = -1;
                } else {
                    $('#bookSearchResults').html('<div class="list-group-item text-danger">No books found</div>');
                }
            },
            error: function() {
                $('#bookSearchResults').html('<div class="list-group-item text-danger">Error searching books</div>');
            }
        });
    }

    // ============================================
    // ✅ SELECT BOOK FROM SEARCH
    // ============================================
    function selectBookFromSearch(bookId) {
        $.ajax({
            url: API.bookInfo + '?id=' + bookId,
            success: function(response) {
                if (response.success && response.data) {
                    selectAndDisplayBook(response.data);
                }
            },
            error: function() {
                Swal.fire('Error', 'Failed to load book', 'error');
            }
        });
    }

    // ============================================
    // ✅ SELECT AND DISPLAY BOOK
    // ============================================
    function selectAndDisplayBook(book) {
        $('#bookSelect').val(book.id).trigger('change');
        displayBookInfo(book);
        $('#bookSearch').val(book.title);
        $('#bookSearchResults').hide();
        bookSelectedIndex = -1;

        $('.selected-book-badge').remove();
        $('#bookSearch').after(`
            <span class="badge bg-success ms-2 selected-book-badge">
                ✓ Selected: ${book.title}
            </span>
        `);
    }

    // ============================================
    // ✅ LOAD MEMBER INFO
    // ============================================
    function loadMemberInfo(memberId) {
        $.ajax({
            url: API.memberInfo,
            data: { member_id: memberId },
            success: function(response) {
                if (response.success && response.data) {
                    displayMemberInfo(response.data.member, response.data);
                }
            }
        });
    }

    // ============================================
    // ✅ DISPLAY MEMBER INFO
    // ============================================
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
        } else {
            status.text('❌ Cannot Borrow').removeClass('bg-success').addClass('bg-danger');
        }
    }

    // ============================================
    // ✅ LOAD AVAILABLE COPIES
    // ============================================
    function loadAvailableCopies(bookId) {
        const select = $('#copySelect');
        select.html('<option value="">-- Loading copies... --</option>');

        $.ajax({
            url: API.availableCopies,
            method: 'GET',
            data: { book_id: bookId },
            dataType: 'json',
            success: function(response) {
                select.empty();
                select.append('<option value="">-- Select Copy --</option>');
                if (response && response.success && response.data && response.data.length > 0) {
                    $.each(response.data, function(index, copy) {
                        select.append(
                            $('<option></option>')
                            .val(copy.id)
                            .text(copy.copy_number + ' - ' + copy.barcode)
                        );
                    });
                } else {
                    select.append('<option value="" disabled>No available copies</option>');
                }
            },
            error: function() {
                select.empty();
                select.append('<option value="">-- Error loading --</option>');
            }
        });
    }

    // ============================================
    // ✅ DISPLAY BOOK INFO
    // ============================================
    function displayBookInfo(book) {
        $('#bookInfo').show();
        $('#dispBookTitle').text(book.title);
        $('#dispBookAuthor').text(book.author_name || 'Unknown');
        $('#dispBookIsbn').text(book.isbn || '-');
        $('#dispBookAvailable').text(book.available_copies || 0);
        loadAvailableCopies(book.id);
    }

    // ============================================
    // ✅ ESCAPE HTML
    // ============================================
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ============================================
// ✅ BARCODE SCANNER — Basic
// ============================================

// ✅ Member Scanner
const memberScanner = new BarcodeScanner('#memberScan', {
    placeholder: '🔍 Scan RFID or enter Member ID...',
    minLength: 2,
    onScan: function(value) {
        console.log('📷 Member scan:', value);
        findMember();
    },
    onError: function(msg) {
        console.warn('⚠️ Member scan error:', msg);
    }
});

// ✅ Book Scanner
const bookScanner = new BarcodeScanner('#bookScan', {
    placeholder: '🔍 Scan Barcode or ISBN...',
    minLength: 3,
    onScan: function(value) {
        console.log('📷 Book scan:', value);
        findBook();
    },
    onError: function(msg) {
        console.warn('⚠️ Book scan error:', msg);
    }
});

// ✅ Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // F2 — Focus Member Scanner
    if (e.key === 'F2') {
        e.preventDefault();
        memberScanner.focus();
        Swal.fire({
            icon: 'info',
            title: 'Member Scan Mode',
            text: 'Scan RFID card or Member ID',
            timer: 1000,
            showConfirmButton: false
        });
    }
    
    // F3 — Focus Book Scanner
    if (e.key === 'F3') {
        e.preventDefault();
        bookScanner.focus();
        Swal.fire({
            icon: 'info',
            title: 'Book Scan Mode',
            text: 'Scan Barcode or ISBN',
            timer: 1000,
            showConfirmButton: false
        });
    }
    
    // Escape — Clear all
    if (e.key === 'Escape') {
        $('#memberScan').val('');
        $('#bookScan').val('');
        $('#memberSearch').val('');
        $('#bookSearch').val('');
    }
});

console.log('✅ Barcode scanners ready — F2: Member, F3: Book');

</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>