<?php
/**
 * Books Export Endpoint (CSV)
 * Includes Barcode column and supports filters: search, category_id, author_id, status
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Book.php';

require_login();

if (!is_admin() && !has_role('librarian')) {
    http_response_code(403);
    exit('Forbidden');
}

$search     = trim($_GET['search'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: null;
$authorId   = filter_input(INPUT_GET, 'author_id', FILTER_VALIDATE_INT) ?: null;
$status     = trim($_GET['status'] ?? '');

$allowedStatuses = ['available', 'borrowed', 'reserved', 'maintenance', 'lost'];
if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$filters = [
    'search'      => $search,
    'category_id' => $categoryId,
    'author_id'   => $authorId,
    'status'      => $status,
];

$bookModel = new Book();
$books = fetchBooksForExport($bookModel, $filters);

// Clear any accidental output buffers before sending CSV headers
while (ob_get_level() > 0) {
    ob_end_clean();
}

$filename = 'books_export_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM ensures Excel reads Unicode / Burmese text cleanly
fwrite($output, "\xEF\xBB\xBF");

// CSV Header Row (Barcode included)
fputcsv($output, [
    'ID',
    'Barcode',
    'Title',
    'Subtitle',
    'ISBN',
    'Author',
    'Category',
    'Publisher',
    'Total Copies',
    'Available Copies',
    'Status'
]);

foreach ($books as $row) {
    $item = is_object($row) ? (array) $row : $row;

    // Support common column names if your schema uses another key
    $barcode = $item['barcode']
        ?? $item['book_barcode']
        ?? $item['barcode_value']
        ?? '';

    fputcsv($output, [
        $item['id'] ?? '',
        $barcode,
        $item['title'] ?? '',
        $item['subtitle'] ?? '',
        $item['isbn'] ?? '',
        $item['author_name'] ?? 'Unknown',
        $item['category_name'] ?? 'Uncategorized',
        $item['publisher_name'] ?? '',
        $item['total_copies'] ?? 0,
        $item['available_copies'] ?? 0,
        $item['status'] ?? ''
    ]);
}

fclose($output);
exit;

function fetchBooksForExport(Book $bookModel, array $filters): array
{
    if (method_exists($bookModel, 'getForExport')) {
        return (array) $bookModel->getForExport($filters);
    }

    if (method_exists($bookModel, 'getFiltered')) {
        return (array) $bookModel->getFiltered($filters);
    }

    if (method_exists($bookModel, 'getAll')) {
        $rows = (array) $bookModel->getAll();
        return filterBooksInMemory($rows, $filters);
    }

    throw new RuntimeException('No compatible query method found on Book model.');
}

function filterBooksInMemory(array $rows, array $filters): array
{
    $search     = mb_strtolower($filters['search'] ?? '');
    $categoryId = $filters['category_id'] ?? null;
    $authorId   = $filters['author_id'] ?? null;
    $status     = $filters['status'] ?? '';

    return array_values(array_filter($rows, function ($row) use ($search, $categoryId, $authorId, $status) {
        $item = is_object($row) ? (array) $row : $row;

        if ($categoryId !== null && (int) ($item['category_id'] ?? 0) !== (int) $categoryId) {
            return false;
        }

        if ($authorId !== null && (int) ($item['author_id'] ?? 0) !== (int) $authorId) {
            return false;
        }

        if ($status !== '' && ($item['status'] ?? '') !== $status) {
            return false;
        }

        if ($search !== '') {
            $barcode = $item['barcode'] ?? $item['book_barcode'] ?? $item['barcode_value'] ?? '';
            $haystack = mb_strtolower(implode(' ', [
                $barcode,
                $item['title'] ?? '',
                $item['subtitle'] ?? '',
                $item['isbn'] ?? '',
                $item['author_name'] ?? '',
            ]));

            if (mb_strpos($haystack, $search) === false) {
                return false;
            }
        }

        return true;
    }));
}