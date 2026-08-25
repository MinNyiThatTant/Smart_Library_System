<?php
$page_title = 'View Book';
$active_page = 'books';

// require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';


require_once __DIR__ . '/../../models/Book.php';

require_login();

// Get book data
$bookId = $_GET['id'] ?? 0;
if (!$bookId) {
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

$bookModel = new Book();
$book = $bookModel->getById($bookId);
if (!$book) {
    $_SESSION['flash_error'] = 'Book not found';
    header('Location: ' . APP_URL . '/views/books/index.php');
    exit;
}

// Increment views
$bookModel->incrementViews($bookId);

// Get copies
$copies = $bookModel->getBookCopies($bookId);

// Get borrow history
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT b.*, u.full_name as member_name, m.membership_number
    FROM borrowings b
    INNER JOIN members m ON b.member_id = m.id
    INNER JOIN users u ON m.user_id = u.id
    WHERE b.book_id = ?
    ORDER BY b.created_at DESC
    LIMIT 20
");
$stmt->execute([$bookId]);
$history = $stmt->fetchAll();


isLibrarian = has_role('librarian') || has_role('admin') || has_role('super_admin');

ob_start();
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Book Details</h1>
    <div>
        <a href="<?= APP_URL ?>/books/edit.php?id=<?= $book['id'] ?>" class="btn btn-warning">
            <i class="fas fa-edit me-2"></i>Edit
        </a>
        <a href="<?= APP_URL ?>/books/" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="row">
    <!-- Book Information -->
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Cover Image</h6>
            </div>
            <div class="card-body text-center">
                <?php if ($book['cover_image']): ?>
                    <img src="<?= APP_URL ?>/<?= $book['cover_image'] ?>" alt="Cover" class="img-fluid" style="max-height: 400px;">
                <?php else: ?>
                    <img src="<?= APP_URL ?>/assets/images/no-cover.png" alt="No Cover" class="img-fluid" style="max-height: 400px;">
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <button class="btn btn-info w-100 mb-2" onclick="printBarcode('<?= $book['barcode'] ?>', '<?= addslashes($book['title']) ?>')">
                    <i class="fas fa-print me-2"></i>Print Barcode
                </button>
                <button class="btn btn-success w-100" onclick="generateQRCode('<?= $book['barcode'] ?>')">
                    <i class="fas fa-qrcode me-2"></i>Generate QR Code
                </button>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Book Details -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Book Information</h6>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 30%">Title</th>
                        <td><?= escape($book['title']) ?></td>
                    </tr>
                    <?php if ($book['subtitle']): ?>
                    <tr>
                        <th>Subtitle</th>
                        <td><?= escape($book['subtitle']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th>ISBN</th>
                        <td><?= escape($book['isbn']) ?></td>
                    </tr>
                    <tr>
                        <th>Barcode</th>
                        <td><strong><?= escape($book['barcode']) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Call Number</th>
                        <td><?= escape($book['call_number']) ?></td>
                    </tr>
                    <tr>
                        <th>Edition</th>
                        <td><?= escape($book['edition']) ?></td>
                    </tr>
                    <tr>
                        <th>Volume</th>
                        <td><?= escape($book['volume']) ?></td>
                    </tr>
                    <tr>
                        <th>Language</th>
                        <td><?= escape($book['language']) ?></td>
                    </tr>
                    <tr>
                        <th>Pages</th>
                        <td><?= $book['pages'] ?></td>
                    </tr>
                    <tr>
                        <th>Publication Year</th>
                        <td><?= $book['publication_year'] ?></td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <td><?= escape($book['category_name'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <th>Author</th>
                        <td><?= escape($book['author_name'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <th>Publisher</th>
                        <td><?= escape($book['publisher_name'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <th>Shelf</th>
                        <td><?= escape($book['shelf_name'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <th>Rack Number</th>
                        <td><?= escape($book['rack_number']) ?></td>
                    </tr>
                    <tr>
                        <th>Total Copies</th>
                        <td><?= $book['total_copies'] ?></td>
                    </tr>
                    <tr>
                        <th>Available Copies</th>
                        <td><span class="badge bg-success"><?= $book['available_copies'] ?></span></td>
                    </tr>
                    <tr>
                        <th>Borrowed Copies</th>
                        <td><span class="badge bg-warning"><?= $book['borrowed_copies'] ?></span></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><?= getStatusBadge($book['status']) ?></td>
                    </tr>
                    <tr>
                        <th>Price</th>
                        <td><?= formatCurrency($book['price']) ?></td>
                    </tr>
                    <tr>
                        <th>Purchase Date</th>
                        <td><?= formatDate($book['purchase_date']) ?></td>
                    </tr>
                    <tr>
                        <th>Accession Number</th>
                        <td><?= escape($book['accession_number']) ?></td>
                    </tr>
                    <tr>
                        <th>Reference Book</th>
                        <td><?= $book['is_reference'] ? 'Yes' : 'No' ?></td>
                    </tr>
                    <tr>
                        <th>Rare Book</th>
                        <td><?= $book['is_rare'] ? 'Yes' : 'No' ?></td>
                    </tr>
                    <tr>
                        <th>Views</th>
                        <td><?= number_format($book['views_count']) ?></td>
                    </tr>
                    <tr>
                        <th>Borrow Count</th>
                        <td><?= number_format($book['borrow_count']) ?></td>
                    </tr>
                    <tr>
                        <th>Rating</th>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="me-2"><?= number_format($book['rating_avg'], 2) ?></span>
                                <div class="text-warning">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?= $i <= round($book['rating_avg']) ? '' : '-o' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php if ($book['description']): ?>
                    <tr>
                        <th>Description</th>
                        <td><?= nl2br(escape($book['description'])) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($book['keywords']): ?>
                    <tr>
                        <th>Keywords</th>
                        <td><?= escape($book['keywords']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Created</th>
                        <td><?= formatDateTime($book['created_at']) ?></td>
                    </tr>
                    <tr>
                        <th>Last Updated</th>
                        <td><?= formatDateTime($book['updated_at']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- Copies -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Copies</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Copy Number</th>
                                <th>Barcode</th>
                                <th>RFID Tag</th>
                                <th>Status</th>
                                <th>Condition</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($copies as $copy): ?>
                                <tr>
                                    <td><?= escape($copy['copy_number']) ?></td>
                                    <td><?= escape($copy['barcode']) ?></td>
                                    <td><?= escape($copy['rfid_tag']) ?></td>
                                    <td><?= getStatusBadge($copy['status']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star<?= $i <= $copy['condition_rating'] ? '' : '-o' ?> text-warning"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Borrow History -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Borrow History</h6>
            </div>
            <div class="card-body">
                <?php if (empty($history)): ?>
                    <p class="text-center text-muted">No borrowing history</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Borrow Date</th>
                                    <th>Due Date</th>
                                    <th>Return Date</th>
                                    <th>Status</th>
                                    <th>Fine</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $record): ?>
                                    <tr>
                                        <td><?= escape($record['member_name']) ?></td>
                                        <td><?= formatDate($record['borrow_date']) ?></td>
                                        <td><?= formatDate($record['due_date']) ?></td>
                                        <td><?= $record['return_date'] ? formatDate($record['return_date']) : '-' ?></td>
                                        <td><?= getStatusBadge($record['status']) ?></td>
                                        <td><?= formatCurrency($record['fine_amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function generateQRCode(data) {
    // Open QR code generator in new window
    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(data);
    window.open(qrUrl, '_blank', 'width=400,height=400');
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>