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
                <!-- ========================================== -->
                <!-- MEMBER SECTION - Search + RFID + Select     -->
                <!-- ========================================== -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-user me-2"></i>Member</h6>
                        </div>
                        <div class="card-body">
                            <!-- ✅ RFID / Member ID Scan -->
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

                            <!-- ✅ Search Member -->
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

                            <!-- ✅ Select Member -->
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

                            <!-- Member Info Display -->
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

                <!-- ========================================== -->
                <!-- BOOK SECTION - Barcode + Search + Select    -->
                <!-- ========================================== -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-book me-2"></i>Book</h6>
                        </div>
                        <div class="card-body">
                            <!-- ✅ Barcode / ISBN Scan -->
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

                            <!-- ✅ Search Book -->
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

                            <!-- ✅ Select Book -->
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

                            <!-- Book Info Display -->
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

                            <!-- Select Copy -->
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
    // ✅ APP_URL from main.php
    // ============================================
    console.log('✅ APP_URL:', APP_URL);
    console.log('✅ CSRF_TOKEN:', CSRF_TOKEN);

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
            if (originalError) {
                return originalError(message, source, lineno, colno, error);
            }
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
        console.log('✅ APP_URL in issue.php:', APP_URL);
        console.log('✅ CSRF_TOKEN in issue.php:', CSRF_TOKEN);

        // ==========================================
        // ENTER KEY HANDLERS
        // ==========================================
        $('#memberScan').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                findMember();
            }
        });

        $('#memberSearch').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                searchMembers();
            }
        });

        $('#bookScan').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                findBook();
            }
        });

        $('#bookSearch').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                searchBooks();
            }
        });

        // ==========================================
        // AUTO-SEARCH ON TYPING (Member)
        // ==========================================
        $('#memberSearch').on('input', function() {
            clearTimeout(searchTimer);
            const query = $(this).val().trim();

            if (query.length < 2) {
                $('#memberSearchResults').hide();
                return;
            }

            searchTimer = setTimeout(function() {
                searchMembers();
            }, 500);
        });

        // ==========================================
        // AUTO-SEARCH ON TYPING (Book)
        // ==========================================
        $('#bookSearch').on('input', function() {
            clearTimeout(searchTimer);
            const query = $(this).val().trim();

            if (query.length < 2) {
                $('#bookSearchResults').hide();
                return;
            }

            searchTimer = setTimeout(function() {
                searchBooks();
            }, 500);
        });

        // ==========================================
        // KEYBOARD NAVIGATION (Member)
        // ==========================================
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
                if (results[selectedIndex]) {
                    results[selectedIndex].click();
                }
            }
        });

        // ==========================================
        // KEYBOARD NAVIGATION (Book)
        // ==========================================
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
                if (results[bookSelectedIndex]) {
                    results[bookSelectedIndex].click();
                }
            }
        });

        // ==========================================
        // MEMBER SELECT CHANGE
        // ==========================================
        $('#memberSelect').on('change', function() {
            const id = $(this).val();
            const selectedText = $(this).find('option:selected').text().trim();

            console.log('👤 Member select changed to:', id);
            console.log('👤 Selected text:', selectedText);

            if (id) {
                // ✅ Load member info from server to get correct data
                loadMemberInfo(id);

                // ✅ Update search box with selected text
                $('#memberSearch').val(selectedText);
            } else {
                $('#memberInfo').hide();
                $('#memberSearch').val('');
                $('.selected-member-badge').remove();
            }
        });

        // ==========================================
        // BOOK SELECT CHANGE
        // ==========================================
        $('#bookSelect').on('change', function() {
            const id = $(this).val();
            console.log('📚 Book selected:', id);

            if (id) {
                $('#copySelect').html('<option value="">-- Loading copies... --</option>');

                $.ajax({
                    url: APP_URL + '/api/books/' + id,
                    success: function(response) {
                        console.log('📖 Book response:', response);
                        if (response.success && response.data) {
                            const book = response.data;
                            $('#bookInfo').show();
                            $('#dispBookTitle').text(book.title);
                            $('#dispBookAuthor').text(book.author_name || 'Unknown');
                            $('#dispBookIsbn').text(book.isbn || '-');
                            $('#dispBookAvailable').text(book.available_copies || 0);
                            loadAvailableCopies(id);

                            // Update search box with selected title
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

        // ==========================================
        // CLOSE SEARCH RESULTS ON CLICK OUTSIDE
        // ==========================================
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

        // ==========================================
        // FORM SUBMIT
        // ==========================================
        // ==========================================
        // FORM SUBMIT - FIXED
        // ==========================================
        $('#issueForm').on('submit', function(e) {
            e.preventDefault();

            const memberId = $('#memberSelect').val();
            const bookId = $('#bookSelect').val();
            const copyId = $('#copySelect').val();
            const notes = $('textarea[name="notes"]').val();

            console.log('📝 Form submit:');
            console.log('  Member ID from select:', memberId);
            console.log('  Book ID:', bookId);
            console.log('  Copy ID:', copyId);

            // ✅ Check if member ID is valid
            if (!memberId || memberId === '') {
                Swal.fire('Error', 'Please select a member', 'error');
                $('#memberSearch').focus();
                return;
            }

            // ✅ Check if the selected member exists in dropdown
            const selectedOption = $('#memberSelect option:selected');
            console.log('  Selected option text:', selectedOption.text());
            console.log('  Selected option value:', selectedOption.val());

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
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const formData = $(this).serialize();
            console.log('📤 Form data:', formData);

            $.ajax({
                url: APP_URL + '/api/borrow/index.php',
                method: 'POST',
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                dataType: 'json',
                success: function(response) {
                    console.log('✅ Success:', response);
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
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Error:', xhr, status, error);
                    console.error('Response:', xhr.responseText);

                    let message = 'Failed to issue book';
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

        // ==========================================
        // RESET
        // ==========================================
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
            url: APP_URL + '/api/borrow/member-info',
            data: {
                rfid: input
            },
            success: function(response) {
                if (response.success && response.data) {
                    const data = response.data;
                    const member = data.member;
                    selectAndDisplayMember(member, data);
                    $('#memberScan').val('');
                } else {
                    $.ajax({
                        url: APP_URL + '/api/borrow/member-info',
                        data: {
                            member_id: input
                        },
                        success: function(resp) {
                            if (resp.success && resp.data) {
                                const data = resp.data;
                                const member = data.member;
                                selectAndDisplayMember(member, data);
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
    // ============================================
    // ✅ SEARCH MEMBERS - FIXED
    // ============================================
    function searchMembers() {
        const query = $('#memberSearch').val().trim();
        if (!query) {
            Swal.fire('Error', 'Please enter a search term', 'error');
            return;
        }

        $('#memberSearchResults').show();
        $('#memberSearchResults').html('<div class="list-group-item">Searching...</div>');

        console.log('🔍 Searching members with query:', query);

        $.ajax({
            url: APP_URL + '/api/members/search',
            method: 'GET',
            data: {
                q: query
            },
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                console.log('✅ Member search response:', response);

                if (response.success && response.data && response.data.length > 0) {
                    let html = '';
                    $.each(response.data, function(index, member) {
                        // ✅ Show member ID in search results for debugging
                        html += `
                        <a href="#" class="list-group-item list-group-item-action" 
                           onclick="selectMemberFromSearch(${member.id})"
                           data-member-id="${member.id}">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${escapeHtml(member.full_name)}</strong>
                                    <br>
                                    <small>ID: ${member.id} | ${escapeHtml(member.membership_number)} | ${escapeHtml(member.email || '')}</small>
                                </div>
                                <span class="badge bg-primary">${escapeHtml(member.membership_type)}</span>
                            </div>
                        </a>
                    `;
                    });
                    $('#memberSearchResults').html(html);
                    selectedIndex = -1;
                } else {
                    $('#memberSearchResults').html(`
                    <div class="list-group-item text-danger">No members found</div>
                `);
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Search error:', xhr, status, error);
                $('#memberSearchResults').html(`
                <div class="list-group-item text-danger">Error searching members</div>
            `);
            }
        });
    }

    // ============================================
    // ✅ SELECT MEMBER FROM SEARCH
    // ============================================
    // ============================================
    // ✅ SELECT MEMBER FROM SEARCH - FIXED
    // ============================================
    function selectMemberFromSearch(memberId) {
        console.log('🔍 Selecting member from search with ID:', memberId);

        // ✅ Show loading
        Swal.fire({
            title: 'Loading...',
            text: 'Please wait...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: APP_URL + '/api/borrow/member-info',
            method: 'GET',
            data: {
                member_id: memberId
            },
            success: function(response) {
                Swal.close();

                console.log('✅ Member info response:', response);

                if (response.success && response.data) {
                    const data = response.data;
                    const member = data.member;

                    console.log('✅ Member loaded:', member);
                    console.log('✅ Member ID from API:', member.id);

                    // ✅ Call selectAndDisplayMember with correct data
                    selectAndDisplayMember(member, data);
                } else {
                    Swal.fire('Error', 'Failed to load member', 'error');
                }
            },
            error: function(xhr) {
                Swal.close();
                console.error('❌ Error loading member:', xhr);
                Swal.fire('Error', 'Failed to load member details', 'error');
            }
        });
    }


    // ============================================
    // ✅ SELECT AND DISPLAY MEMBER - FIXED
    // ============================================
    // ============================================
    // ✅ SELECT AND DISPLAY MEMBER - FINAL FIX
    // ============================================
    // ============================================
    // ✅ SELECT AND DISPLAY MEMBER - FINAL FIX
    // ============================================
    function selectAndDisplayMember(member, data) {
        console.log('🔍 selectAndDisplayMember called:', member);
        console.log('🔍 Member ID (from API):', member.id); // Should be 31
        console.log('🔍 User ID (from API):', member.user_id); // Should be 44
        console.log('🔍 Member Name:', member.full_name);
        console.log('🔍 Member Membership:', member.membership_number);

        // ✅ Use member.id (which is the actual member ID from database)
        const memberId = member.id;

        // ✅ 1. Check if member exists in dropdown
        let optionExists = false;
        let matchedOption = null;

        $('#memberSelect option').each(function() {
            if ($(this).val() == memberId) {
                optionExists = true;
                matchedOption = $(this);
                console.log('✅ Found option with value:', $(this).val(), 'Text:', $(this).text());
                return false;
            }
        });

        console.log('Member exists in dropdown?', optionExists);

        // ✅ 2. If not exists, add it
        if (!optionExists) {
            $('#memberSelect').append(
                $('<option></option>')
                .val(memberId) // ✅ Use member ID (31), not user_id
                .text(member.full_name + ' (' + member.membership_number + ')')
            );
            console.log('✅ Added member to dropdown');
        } else {
            // ✅ 3. Update the existing option text if it's wrong
            const expectedText = member.full_name + ' (' + member.membership_number + ')';
            const currentText = matchedOption.text().trim();

            if (currentText !== expectedText) {
                console.log('⚠️ Option text mismatch!');
                console.log('  Current text:', currentText);
                console.log('  Expected text:', expectedText);
                matchedOption.text(expectedText);
                console.log('✅ Updated option text to:', expectedText);
            }
        }

        // ✅ 4. Set select value to member ID (31)
        $('#memberSelect').val(memberId);

        // ✅ 5. Verify
        const selectedValue = $('#memberSelect').val();
        const selectedText = $('#memberSelect option:selected').text().trim();

        console.log('✅ After setting:');
        console.log('  Select value:', selectedValue);
        console.log('  Selected text:', selectedText);
        console.log('  Expected:', memberId, member.full_name);

        // ✅ 6. If still wrong, fix by removing and re-adding
        if (selectedValue != memberId || !selectedText.includes(member.full_name)) {
            console.log('⚠️ Still wrong! Force fixing...');
            $('#memberSelect option[value="' + memberId + '"]').remove();
            $('#memberSelect').append(
                $('<option></option>')
                .val(memberId)
                .text(member.full_name + ' (' + member.membership_number + ')')
            );
            $('#memberSelect').val(memberId);
            console.log('✅ Fixed! New select value:', $('#memberSelect').val());
            console.log('✅ New selected text:', $('#memberSelect option:selected').text());
        }

        // ✅ 7. Display member info
        displayMemberInfo(member, data);

        // ✅ 8. Update search box
        $('#memberSearch').val(member.full_name);

        // ✅ 9. Hide search results
        $('#memberSearchResults').hide();
        selectedIndex = -1;

        // ✅ 10. Show selected badge
        $('.selected-member-badge').remove();
        $('#memberSearch').after(`
        <span class="badge bg-success ms-2 selected-member-badge">
            ✓ Selected: ${member.full_name} (${member.membership_number})
        </span>
    `);

        console.log('✅ Member selected successfully:', member.full_name);
        console.log('✅ Member ID used in select:', memberId);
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
            url: APP_URL + '/api/books/barcode',
            data: {
                barcode: input
            },
            success: function(response) {
                if (response.success && response.data) {
                    const book = response.data;
                    selectAndDisplayBook(book);
                    $('#bookScan').val('');
                } else {
                    $.ajax({
                        url: APP_URL + '/api/books/isbn',
                        data: {
                            isbn: input
                        },
                        success: function(resp) {
                            if (resp.success && resp.data) {
                                const book = resp.data;
                                selectAndDisplayBook(book);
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
            url: APP_URL + '/api/books/search',
            method: 'GET',
            data: {
                q: query
            },
            dataType: 'json',
            success: function(response) {
                console.log('✅ Book search response:', response);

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
                        </a>
                    `;
                    });
                    $('#bookSearchResults').html(html);
                    bookSelectedIndex = -1;
                } else {
                    $('#bookSearchResults').html(`
                    <div class="list-group-item text-danger">No books found</div>
                `);
                }
            },
            error: function(xhr) {
                console.error('❌ Search error:', xhr);
                $('#bookSearchResults').html(`
                <div class="list-group-item text-danger">Error searching books</div>
            `);
            }
        });
    }

    // ============================================
    // ✅ SELECT BOOK FROM SEARCH
    // ============================================
    function selectBookFromSearch(bookId) {
        console.log('🔍 Selecting book from search:', bookId);

        $.ajax({
            url: APP_URL + '/api/books/index.php?id=' + bookId,
            success: function(response) {
                if (response.success && response.data) {
                    const book = response.data;
                    selectAndDisplayBook(book);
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
        // ✅ 1. Set select dropdown
        $('#bookSelect').val(book.id).trigger('change');

        // ✅ 2. Display book info
        displayBookInfo(book);

        // ✅ 3. Update search box
        $('#bookSearch').val(book.title);

        // ✅ 4. Hide search results
        $('#bookSearchResults').hide();
        bookSelectedIndex = -1;

        // ✅ 5. Show selected badge
        $('.selected-book-badge').remove();
        $('#bookSearch').after(`
        <span class="badge bg-success ms-2 selected-book-badge">
            ✓ Selected: ${book.title}
        </span>
    `);

        console.log('✅ Book selected:', book.title);
    }

    // ============================================
    // ✅ LOAD MEMBER INFO
    // ============================================
    function loadMemberInfo(memberId) {
        $.ajax({
            url: APP_URL + '/api/borrow/member-info',
            data: {
                member_id: memberId
            },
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
        console.log('🔍 Loading copies for book ID:', bookId);

        const select = $('#copySelect');
        select.html('<option value="">-- Loading copies... --</option>');

        if (typeof APP_URL === 'undefined') {
            console.error('❌ APP_URL is not defined!');
            select.html('<option value="">-- Configuration Error --</option>');
            return;
        }

        $.ajax({
            url: APP_URL + '/api/borrow/available-copies.php',
            method: 'GET',
            data: {
                book_id: bookId
            },
            dataType: 'json',
            success: function(response) {
                console.log('✅ Copies response:', response);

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
                    console.log('✅ Loaded ' + response.data.length + ' copies');
                } else {
                    select.append('<option value="" disabled>No available copies</option>');
                    console.log('❌ No available copies');
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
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
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>