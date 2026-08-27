<?php

/**
 * Book Model
 */

class Book
{
    private $db;
    private $table = 'books';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($limit = null, $offset = null, $filters = [])
    {
        $sql = "SELECT b.*, c.name as category_name, a.name as author_name, 
                       p.name as publisher_name, s.name as shelf_name,
                       (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'available') as available_count
                FROM {$this->table} b
                LEFT JOIN categories c ON b.category_id = c.id
                LEFT JOIN authors a ON b.author_id = a.id
                LEFT JOIN publishers p ON b.publisher_id = p.id
                LEFT JOIN shelves s ON b.shelf_id = s.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND (b.title LIKE ? OR b.isbn LIKE ? OR b.barcode LIKE ? OR b.call_number LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND b.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['author_id'])) {
            $sql .= " AND b.author_id = ?";
            $params[] = $filters['author_id'];
        }

        if (!empty($filters['publisher_id'])) {
            $sql .= " AND b.publisher_id = ?";
            $params[] = $filters['publisher_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND b.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['year_from'])) {
            $sql .= " AND b.publication_year >= ?";
            $params[] = $filters['year_from'];
        }

        if (!empty($filters['year_to'])) {
            $sql .= " AND b.publication_year <= ?";
            $params[] = $filters['year_to'];
        }

        if (!empty($filters['language'])) {
            $sql .= " AND b.language = ?";
            $params[] = $filters['language'];
        }

        $sql .= " ORDER BY b.created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCount($filters = [])
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND (title LIKE ? OR isbn LIKE ? OR barcode LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT b.*, c.name as category_name, a.name as author_name, 
                   p.name as publisher_name, s.name as shelf_name,
                   (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id) as total_copies_count,
                   (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'available') as available_count,
                   (SELECT COUNT(*) FROM book_copies WHERE book_id = b.id AND status = 'borrowed') as borrowed_count
            FROM {$this->table} b
            LEFT JOIN categories c ON b.category_id = c.id
            LEFT JOIN authors a ON b.author_id = a.id
            LEFT JOIN publishers p ON b.publisher_id = p.id
            LEFT JOIN shelves s ON b.shelf_id = s.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByISBN($isbn)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE isbn = ?");
        $stmt->execute([$isbn]);
        return $stmt->fetch();
    }

    public function getByBarcode($barcode)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE barcode = ?");
        $stmt->execute([$barcode]);
        return $stmt->fetch();
    }

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} 
                (title, subtitle, isbn, barcode, call_number, edition, volume, 
                 language, pages, publication_year, description, cover_image, 
                 category_id, author_id, publisher_id, shelf_id, rack_number, 
                 total_copies, available_copies, borrowed_copies, reserved_copies, 
                 damaged_copies, lost_copies, status, accession_number, price, 
                 purchase_date, condition_rating, is_reference, is_rare, keywords) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['title'],
            $data['subtitle'] ?? null,
            $data['isbn'] ?? null,
            $data['barcode'] ?? generateBarcode(),
            $data['call_number'] ?? null,
            $data['edition'] ?? null,
            $data['volume'] ?? null,
            $data['language'] ?? 'English',
            $data['pages'] ?? null,
            $data['publication_year'] ?? null,
            $data['description'] ?? null,
            $data['cover_image'] ?? null,
            $data['category_id'] ?? null,
            $data['author_id'] ?? null,
            $data['publisher_id'] ?? null,
            $data['shelf_id'] ?? null,
            $data['rack_number'] ?? null,
            $data['total_copies'] ?? 1,
            $data['available_copies'] ?? 1,
            0,
            0,
            0,
            0,
            $data['status'] ?? 'available',
            $data['accession_number'] ?? generateAccessionNumber(),
            $data['price'] ?? null,
            $data['purchase_date'] ?? null,
            $data['condition_rating'] ?? 5,
            $data['is_reference'] ?? 0,
            $data['is_rare'] ?? 0,
            $data['keywords'] ?? null
        ]);
    }

    public function update($id, $data)
    {
        $fields = [];
        $params = [];

        $allowedFields = [
            'title',
            'subtitle',
            'isbn',
            'barcode',
            'call_number',
            'edition',
            'volume',
            'language',
            'pages',
            'publication_year',
            'description',
            'cover_image',
            'category_id',
            'author_id',
            'publisher_id',
            'shelf_id',
            'rack_number',
            'total_copies',
            'available_copies',
            'borrowed_copies',
            'reserved_copies',
            'damaged_copies',
            'lost_copies',
            'status',
            'accession_number',
            'price',
            'purchase_date',
            'condition_rating',
            'is_reference',
            'is_rare',
            'keywords'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        $params[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete($id)
    {
        // Delete copies first
        $stmt = $this->db->prepare("DELETE FROM book_copies WHERE book_id = ?");
        $stmt->execute([$id]);

        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function incrementViews($id)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET views_count = views_count + 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function updateRating($id, $rating)
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} 
            SET rating_avg = (rating_avg * 0.9) + (? * 0.1) 
            WHERE id = ?
        ");
        return $stmt->execute([$rating, $id]);
    }

    public function getPopularBooks($limit = 10)
    {
        $stmt = $this->db->prepare("
            SELECT b.*, COUNT(br.id) as borrow_count 
            FROM {$this->table} b
            LEFT JOIN borrowings br ON b.id = br.book_id
            WHERE b.status = 'available'
            GROUP BY b.id
            ORDER BY borrow_count DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getNewBooks($limit = 10)
    {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE status = 'available' 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getBooksByCategory($categoryId, $limit = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE category_id = ? AND status = 'available'";
        if ($limit) {
            $sql .= " LIMIT ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$categoryId, $limit]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$categoryId]);
        }
        return $stmt->fetchAll();
    }

    public function getBookCopies($bookId)
    {
        $stmt = $this->db->prepare("SELECT * FROM book_copies WHERE book_id = ?");
        $stmt->execute([$bookId]);
        return $stmt->fetchAll();
    }

    public function getBookCopyByBarcode($barcode)
    {
        $stmt = $this->db->prepare("
            SELECT bc.*, b.title as book_title, b.isbn, b.call_number
            FROM book_copies bc
            INNER JOIN books b ON bc.book_id = b.id
            WHERE bc.barcode = ?
        ");
        $stmt->execute([$barcode]);
        return $stmt->fetch();
    }

    public function getBookCopyByRFID($rfid)
    {
        $stmt = $this->db->prepare("
            SELECT bc.*, b.title as book_title, b.isbn, b.call_number
            FROM book_copies bc
            INNER JOIN books b ON bc.book_id = b.id
            WHERE bc.rfid_tag = ?
        ");
        $stmt->execute([$rfid]);
        return $stmt->fetch();
    }

    public function addBookCopy($data)
    {
        $sql = "INSERT INTO book_copies (book_id, copy_number, barcode, rfid_tag, status, condition_rating, purchase_date, price, location, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['book_id'],
            $data['copy_number'],
            $data['barcode'] ?? generateBarcode(),
            $data['rfid_tag'] ?? generateRFIDTag(),
            $data['status'] ?? 'available',
            $data['condition_rating'] ?? 5,
            $data['purchase_date'] ?? date('Y-m-d'),
            $data['price'] ?? null,
            $data['location'] ?? null,
            $data['notes'] ?? null
        ]);
    }

    public function updateBookCopy($id, $data)
    {
        $fields = [];
        $params = [];

        $allowedFields = [
            'copy_number',
            'barcode',
            'rfid_tag',
            'status',
            'condition_rating',
            'purchase_date',
            'price',
            'location',
            'notes'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        $params[] = $id;
        $sql = "UPDATE book_copies SET " . implode(', ', $fields) . " WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function deleteBookCopy($id)
    {
        $stmt = $this->db->prepare("DELETE FROM book_copies WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getTotalBooks()
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table}");
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getAvailableBooks()
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'available' AND available_copies > 0");
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getTotalCopies()
    {
        $stmt = $this->db->prepare("SELECT SUM(total_copies) as total FROM {$this->table}");
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getAvailableCopies()
    {
        $stmt = $this->db->prepare("SELECT SUM(available_copies) as total FROM {$this->table}");
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getCategoryCounts()
    {
        $stmt = $this->db->prepare("
            SELECT c.name, COUNT(b.id) as count 
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id
            GROUP BY c.id
            ORDER BY count DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function searchBooks($query, $limit = 20)
    {
        $stmt = $this->db->prepare("
            SELECT b.*, c.name as category_name, a.name as author_name,
                   MATCH(b.title, b.subtitle, b.description, b.keywords) 
                   AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
            FROM {$this->table} b
            LEFT JOIN categories c ON b.category_id = c.id
            LEFT JOIN authors a ON b.author_id = a.id
            WHERE MATCH(b.title, b.subtitle, b.description, b.keywords) 
                  AGAINST(? IN NATURAL LANGUAGE MODE)
               OR b.title LIKE ?
               OR b.isbn LIKE ?
               OR b.barcode LIKE ?
            ORDER BY relevance DESC
            LIMIT ?
        ");
        $search = '%' . $query . '%';
        $stmt->execute([$query, $query, $search, $search, $search, $limit]);
        return $stmt->fetchAll();
    }

    public function importBooks($books)
    {
        $this->db->beginTransaction();
        try {
            foreach ($books as $book) {
                $this->create($book);
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function exportBooks($filters = [])
    {
        return $this->getAll(null, null, $filters);
    }


    /**
     * Get book copy by ID
     */
    public function getBookCopyById($copyId)
    {
        $stmt = $this->db->prepare("
        SELECT bc.*, b.title, b.isbn, b.barcode as book_barcode
        FROM book_copies bc
        INNER JOIN books b ON bc.book_id = b.id
        WHERE bc.id = ?
    ");
        $stmt->execute([$copyId]);
        return $stmt->fetch();
    }
}
