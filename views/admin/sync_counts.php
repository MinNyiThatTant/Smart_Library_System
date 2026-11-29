<?php
/**
 * Admin Tool: Sync Book Counts
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

$db = db();

// search Mismatched counts 
$stmt = $db->query("
    SELECT 
        b.id,
        b.title,
        b.total_copies AS book_total,
        b.available_copies AS book_available,
        (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id) AS actual_total,
        (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'available') AS actual_available
    FROM books b
    WHERE 
        b.total_copies != (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id)
        OR b.available_copies != (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'available')
");
$mismatched = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sync Book Counts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Sync Book Counts</h2>
    
    <?php if (empty($mismatched)): ?>
        <div class="alert alert-success">All counts are correct!</div>
    <?php else: ?>
        <div class="alert alert-warning">
            ⚠️ <?php echo count($mismatched); ?> books with mismatched counts
        </div>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Book Total</th>
                    <th>Actual Total</th>
                    <th>Book Available</th>
                    <th>Actual Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mismatched as $m): ?>
                    <tr>
                        <td><?php echo $m['id']; ?></td>
                        <td><?php echo htmlspecialchars($m['title']); ?></td>
                        <td class="<?php echo $m['book_total'] != $m['actual_total'] ? 'text-danger' : ''; ?>">
                            <?php echo $m['book_total']; ?>
                        </td>
                        <td><?php echo $m['actual_total']; ?></td>
                        <td class="<?php echo $m['book_available'] != $m['actual_available'] ? 'text-danger' : ''; ?>">
                            <?php echo $m['book_available']; ?>
                        </td>
                        <td><?php echo $m['actual_available']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <form method="POST">
            <button type="submit" name="sync" class="btn btn-primary">Sync All</button>
        </form>
        
        <?php
        if (isset($_POST['sync'])) {
            $sql = "UPDATE books b
                    SET 
                        total_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id),
                        available_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'available'),
                        borrowed_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'borrowed'),
                        reserved_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'reserved'),
                        damaged_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status IN ('damaged', 'in_repair')),
                        lost_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'lost')";
            $db->exec($sql);
            echo "<div class='alert alert-success mt-3'>Synced! <a href=''>Refresh</a></div>";
        }
        ?>
    <?php endif; ?>
</div>
</body>
</html>