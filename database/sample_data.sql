    -- Sample Data for Smart AI Library Management System

-- ============================================
-- CATEGORIES
-- ============================================
INSERT INTO categories (name, description) VALUES
('Fiction', 'Fictional books including novels, short stories, and poetry'),
('Non-Fiction', 'Factual books including biographies, history, and science'),
('Science', 'Scientific books covering physics, chemistry, biology, and more'),
('Technology', 'Books about computers, programming, and IT'),
('Mathematics', 'Mathematical books covering algebra, calculus, geometry, etc.'),
('History', 'Historical books about past events and civilizations'),
('Philosophy', 'Philosophical works and critical thinking'),
('Psychology', 'Books about human psychology and behavior'),
('Business', 'Business, management, and economics books'),
('Art', 'Art, design, and architecture books'),
('Music', 'Music theory, history, and instruction books'),
('Sports', 'Sports and fitness related books'),
('Health', 'Health, wellness, and medical books'),
('Travel', 'Travel guides and exploration books'),
('Cooking', 'Cookbooks and culinary arts'),
('Children', 'Children''s books and young adult fiction'),
('Reference', 'Reference books including dictionaries and encyclopedias'),
('Religious', 'Religious and spiritual books'),
('Science Fiction', 'Science fiction and fantasy books'),
('Mystery', 'Mystery and crime fiction');

-- ============================================
-- AUTHORS
-- ============================================
INSERT INTO authors (name, nationality, biography) VALUES
('J.K. Rowling', 'British', 'British author best known for the Harry Potter series'),
('George R.R. Martin', 'American', 'American novelist and short story writer, author of A Song of Ice and Fire'),
('J.R.R. Tolkien', 'British', 'English writer, poet, philologist, and university professor'),
('Agatha Christie', 'British', 'English writer known for her 66 detective novels'),
('Stephen King', 'American', 'American author of horror, supernatural fiction, suspense, crime, science-fiction, and fantasy'),
('Isaac Asimov', 'American', 'American writer and professor of biochemistry, known for his science fiction works'),
('Arthur C. Clarke', 'British', 'British science fiction writer, inventor, and futurist'),
('Robert A. Heinlein', 'American', 'American science fiction author and aeronautical engineer'),
('Douglas Adams', 'British', 'English author, screenwriter, essayist, humorist, satirist and dramatist'),
('Neil Gaiman', 'British', 'English author of short fiction, novels, comic books, graphic novels, audio theatre, and films'),
('Terry Pratchett', 'British', 'English author of fantasy novels, comedic and satirical'),
('Margaret Atwood', 'Canadian', 'Canadian poet, novelist, literary critic, essayist, teacher, environmental activist, and inventor'),
('Toni Morrison', 'American', 'American novelist, essayist, editor, teacher, and professor emerita at Princeton University'),
('Ernest Hemingway', 'American', 'American novelist, short-story writer, journalist, and sportsman'),
('F. Scott Fitzgerald', 'American', 'American novelist and short story writer, widely regarded as one of the greatest American writers of the 20th century'),
('Mark Twain', 'American', 'American writer, humorist, entrepreneur, publisher, and lecturer'),
('Charles Dickens', 'British', 'English writer and social critic, created some of the world''s best-known fictional characters'),
('Jane Austen', 'British', 'English novelist known primarily for her six major novels'),
('William Shakespeare', 'British', 'English poet, playwright, and actor, widely regarded as the greatest writer in the English language'),
('Leo Tolstoy', 'Russian', 'Russian writer who is regarded as one of the greatest authors of all time');

-- ============================================
-- PUBLISHERS
-- ============================================
INSERT INTO publishers (name, address, phone, email, website) VALUES
('Penguin Random House', '1745 Broadway, New York, NY 10019', '+1-212-782-9000', 'info@penguinrandomhouse.com', 'https://www.penguinrandomhouse.com'),
('HarperCollins', '195 Broadway, New York, NY 10007', '+1-212-207-7000', 'info@harpercollins.com', 'https://www.harpercollins.com'),
('Simon & Schuster', '1230 Avenue of the Americas, New York, NY 10020', '+1-212-698-7000', 'info@simonandschuster.com', 'https://www.simonandschuster.com'),
('Hachette Livre', '1290 Avenue of the Americas, New York, NY 10104', '+1-212-364-1100', 'contact@hachettebookgroup.com', 'https://www.hachettebookgroup.com'),
('Macmillan Publishers', '120 Broadway, New York, NY 10271', '+1-212-576-9400', 'info@macmillan.com', 'https://www.macmillan.com'),
('Scholastic', '557 Broadway, New York, NY 10012', '+1-212-343-6100', 'info@scholastic.com', 'https://www.scholastic.com'),
('Oxford University Press', 'Great Clarendon Street, Oxford OX2 6DP, UK', '+44-1865-556767', 'info@oup.com', 'https://global.oup.com'),
('Cambridge University Press', 'University Printing House, Cambridge CB2 8BS, UK', '+44-1223-358331', 'info@cambridge.org', 'https://www.cambridge.org'),
('Elsevier', 'Radarweg 29, 1043 NX Amsterdam, Netherlands', '+31-20-485-3911', 'info@elsevier.com', 'https://www.elsevier.com'),
('Springer Nature', 'Heidelberger Platz 3, 14197 Berlin, Germany', '+49-30-82787-0', 'info@springernature.com', 'https://www.springernature.com'),
('Wiley', '111 River Street, Hoboken, NJ 07030', '+1-201-748-6000', 'info@wiley.com', 'https://www.wiley.com'),
('Taylor & Francis', '2-4 Park Square, Milton Park, Abingdon OX14 4RN, UK', '+44-1235-400-400', 'info@taylorandfrancis.com', 'https://www.taylorandfrancis.com'),
('SAGE Publications', '2455 Teller Road, Thousand Oaks, CA 91320', '+1-805-410-7000', 'info@sagepub.com', 'https://www.sagepub.com'),
('Pearson Education', '221 River Street, Hoboken, NJ 07030', '+1-877-964-4380', 'info@pearson.com', 'https://www.pearson.com'),
('McGraw-Hill Education', '1325 Avenue of the Americas, New York, NY 10019', '+1-212-904-2000', 'info@mheducation.com', 'https://www.mheducation.com');

-- ============================================
-- SHELVES
-- ============================================
INSERT INTO shelves (name, location, rack_number, capacity) VALUES
('Fiction A', 'Floor 1, Section A', 'A-001', 200),
('Fiction B', 'Floor 1, Section B', 'A-002', 200),
('Non-Fiction A', 'Floor 2, Section A', 'B-001', 150),
('Non-Fiction B', 'Floor 2, Section B', 'B-002', 150),
('Science & Tech', 'Floor 3, Section A', 'C-001', 100),
('Mathematics', 'Floor 3, Section B', 'C-002', 100),
('History & Phil', 'Floor 4, Section A', 'D-001', 100),
('Arts & Music', 'Floor 4, Section B', 'D-002', 100),
('Business & Law', 'Floor 5, Section A', 'E-001', 100),
('Reference', 'Floor 5, Section B', 'E-002', 150),
('Children''s', 'Floor 1, Section C', 'F-001', 150),
('Periodicals', 'Floor 2, Section C', 'F-002', 80),
('Rare Books', 'Floor 5, Section D', 'G-001', 50),
('Reserved', 'Floor 3, Section D', 'G-002', 100);

-- ============================================
-- BOOKS
-- ============================================
INSERT INTO books (title, isbn, barcode, call_number, edition, language, pages, publication_year, description, category_id, author_id, publisher_id, shelf_id, rack_number, total_copies, available_copies, price, purchase_date, status) VALUES
('Harry Potter and the Philosopher''s Stone', '9780747532699', 'BAR000001', 'FIC-ROW-001', '1st', 'English', 223, 1997, 'The first novel in the Harry Potter series', 1, 1, 1, 1, 'A-001-01', 5, 5, 19.99, '2023-01-15', 'available'),
('Harry Potter and the Chamber of Secrets', '9780747538493', 'BAR000002', 'FIC-ROW-002', '1st', 'English', 251, 1998, 'The second novel in the Harry Potter series', 1, 1, 1, 1, 'A-001-02', 5, 5, 19.99, '2023-01-15', 'available'),
('Harry Potter and the Prisoner of Azkaban', '9780747542155', 'BAR000003', 'FIC-ROW-003', '1st', 'English', 317, 1999, 'The third novel in the Harry Potter series', 1, 1, 1, 1, 'A-001-03', 5, 5, 19.99, '2023-01-15', 'available'),
('A Game of Thrones', '9780553103540', 'BAR000004', 'FIC-MAR-001', '1st', 'English', 694, 1996, 'First novel in the A Song of Ice and Fire series', 19, 2, 2, 1, 'A-001-04', 3, 3, 29.99, '2023-02-01', 'available'),
('The Fellowship of the Ring', '9780261102354', 'BAR000005', 'FIC-TOL-001', '1st', 'English', 423, 1954, 'First volume of The Lord of the Rings', 19, 3, 3, 1, 'A-001-05', 4, 4, 24.99, '2023-02-01', 'available'),
('The Two Towers', '9780261102361', 'BAR000006', 'FIC-TOL-002', '1st', 'English', 352, 1954, 'Second volume of The Lord of the Rings', 19, 3, 3, 1, 'A-001-06', 4, 4, 24.99, '2023-02-01', 'available'),
('The Return of the King', '9780261102378', 'BAR000007', 'FIC-TOL-003', '1st', 'English', 416, 1955, 'Third volume of The Lord of the Rings', 19, 3, 3, 1, 'A-001-07', 4, 4, 24.99, '2023-02-01', 'available'),
('Murder on the Orient Express', '9780062693662', 'BAR000008', 'FIC-CHR-001', '1st', 'English', 256, 1934, 'A Hercule Poirot mystery', 20, 4, 2, 1, 'A-001-08', 3, 3, 15.99, '2023-02-15', 'available'),
('The Shining', '9780307743657', 'BAR000009', 'FIC-KIN-001', '1st', 'English', 447, 1977, 'Horror novel by Stephen King', 1, 5, 3, 1, 'A-001-09', 3, 3, 18.99, '2023-02-15', 'available'),
('Foundation', '9780553293357', 'BAR000010', 'SCI-ASI-001', '1st', 'English', 244, 1951, 'First book in the Foundation series', 19, 6, 3, 5, 'C-001-01', 3, 3, 16.99, '2023-03-01', 'available'),
('2001: A Space Odyssey', '9780451457998', 'BAR000011', 'SCI-CLA-001', '1st', 'English', 221, 1968, 'Science fiction novel by Arthur C. Clarke', 19, 7, 3, 5, 'C-001-02', 3, 3, 14.99, '2023-03-01', 'available'),
('Stranger in a Strange Land', '9780441788385', 'BAR000012', 'SCI-HEI-001', '1st', 'English', 528, 1961, 'Science fiction novel by Robert A. Heinlein', 19, 8, 3, 5, 'C-001-03', 2, 2, 15.99, '2023-03-01', 'available'),
('The Hitchhiker''s Guide to the Galaxy', '9780345391803', 'BAR000013', 'SCI-ADA-001', '1st', 'English', 224, 1979, 'Comedy science fiction series', 19, 9, 3, 5, 'C-001-04', 4, 4, 12.99, '2023-03-15', 'available'),
('American Gods', '9780380789030', 'BAR000014', 'FIC-GAI-001', '1st', 'English', 465, 2001, 'Fantasy novel by Neil Gaiman', 19, 10, 2, 1, 'A-001-10', 3, 3, 17.99, '2023-03-15', 'available'),
('The Color of Magic', '9780062225672', 'BAR000015', 'FIC-PRA-001', '1st', 'English', 285, 1983, 'First Discworld novel', 19, 11, 2, 1, 'A-001-11', 3, 3, 14.99, '2023-03-15', 'available'),
('The Handmaid''s Tale', '9780385490818', 'BAR000016', 'FIC-ATW-001', '1st', 'English', 311, 1985, 'Dystopian novel by Margaret Atwood', 19, 12, 3, 1, 'A-001-12', 4, 4, 16.99, '2023-04-01', 'available'),
('Beloved', '9781400033416', 'BAR000017', 'FIC-MOR-001', '1st', 'English', 324, 1987, 'Novel by Toni Morrison', 1, 13, 3, 1, 'A-001-13', 3, 3, 15.99, '2023-04-01', 'available'),
('The Old Man and the Sea', '9780684801223', 'BAR000018', 'FIC-HEM-001', '1st', 'English', 127, 1952, 'Novella by Ernest Hemingway', 1, 14, 3, 1, 'A-001-14', 3, 3, 12.99, '2023-04-01', 'available'),
('The Great Gatsby', '9780743273565', 'BAR000019', 'FIC-FIT-001', '1st', 'English', 180, 1925, 'Novel by F. Scott Fitzgerald', 1, 15, 3, 1, 'A-001-15', 5, 5, 10.99, '2023-04-15', 'available'),
('Adventures of Huckleberry Finn', '9780142437179', 'BAR000020', 'FIC-TWA-001', '1st', 'English', 327, 1884, 'Novel by Mark Twain', 1, 16, 4, 1, 'A-001-16', 4, 4, 11.99, '2023-04-15', 'available');

-- ============================================
-- BOOK COPIES
-- ============================================
INSERT INTO book_copies (book_id, copy_number, barcode, rfid_tag, status, condition_rating, purchase_date, price)
SELECT 
    b.id,
    CONCAT('COPY-', LPAD(ROW_NUMBER() OVER (PARTITION BY book_id ORDER BY copy_number), 3, '0')),
    CONCAT('BAR', LPAD(id, 7, '0')),
    CONCAT('RFID', LPAD(id, 10, '0')),
    'available',
    5,
    b.purchase_date,
    b.price
FROM books b
CROSS JOIN (SELECT 1 AS copy_number UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) copies
WHERE copies.copy_number <= b.total_copies
ORDER BY b.id, copy_number;

-- ============================================
-- SAMPLE MEMBERS (Users + Members)
-- ============================================
-- Password for all sample users: Password123
-- Insert Users
INSERT INTO users (username, email, password_hash, full_name, role, department, major, student_id, phone, is_active) VALUES
('admin', 'admin@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin', 'Administration', 'Library Science', 'ADM001', '+1234567891', TRUE),
('librarian', 'librarian@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Librarian User', 'librarian', 'Library', 'Library Science', 'LIB001', '+1234567892', TRUE),
('teacher1', 'teacher1@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'teacher', 'Science', 'Physics', 'TCH001', '+1234567893', TRUE),
('teacher2', 'teacher2@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mary Johnson', 'teacher', 'Mathematics', 'Pure Mathematics', 'TCH002', '+1234567894', TRUE),
('student1', 'student1@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Wonderland', 'student', 'Science', 'Computer Science', 'STU001', '+1234567895', TRUE),
('student2', 'student2@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob Builder', 'student', 'Science', 'Engineering', 'STU002', '+1234567896', TRUE),
('student3', 'student3@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Charlie Brown', 'student', 'Arts', 'Literature', 'STU003', '+1234567897', TRUE),
('student4', 'student4@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Diana Prince', 'student', 'Science', 'Biology', 'STU004', '+1234567898', TRUE),
('student5', 'student5@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Edward Norton', 'student', 'Business', 'Economics', 'STU005', '+1234567899', TRUE);

-- Insert Members
INSERT INTO members (user_id, membership_number, membership_type, join_date, expiry_date, borrow_limit, is_verified, rfid_card_number) VALUES
(2, 'MEM000002', 'staff', '2024-01-01', '2025-12-31', 10, TRUE, 'RFID000001'),
(3, 'MEM000003', 'staff', '2024-01-01', '2025-12-31', 10, TRUE, 'RFID000002'),
(4, 'MEM000004', 'teacher', '2024-01-15', '2025-12-31', 15, TRUE, 'RFID000003'),
(5, 'MEM000005', 'teacher', '2024-01-15', '2025-12-31', 15, TRUE, 'RFID000004'),
(6, 'MEM000006', 'student', '2024-02-01', '2025-01-31', 5, TRUE, 'RFID000005'),
(7, 'MEM000007', 'student', '2024-02-01', '2025-01-31', 5, TRUE, 'RFID000006'),
(8, 'MEM000008', 'student', '2024-02-01', '2025-01-31', 5, TRUE, 'RFID000007'),
(9, 'MEM000009', 'student', '2024-02-01', '2025-01-31', 5, TRUE, 'RFID000008'),
(10, 'MEM000010', 'student', '2024-02-01', '2025-01-31', 5, TRUE, 'RFID000009');

-- ============================================
-- SAMPLE BORROWINGS
-- ============================================
INSERT INTO borrowings (member_id, book_id, book_copy_id, borrow_date, due_date, return_date, actual_return_date, status, issued_by, notes) VALUES
(6, 1, 1, '2024-01-15', '2024-01-29', '2024-01-28', '2024-01-28', 'returned', 3, 'On-time return'),
(6, 2, 6, '2024-02-01', '2024-02-15', '2024-02-14', '2024-02-14', 'returned', 3, 'Returned early'),
(7, 3, 11, '2024-02-15', '2024-02-29', '2024-02-28', '2024-02-28', 'returned', 3, 'On-time return'),
(7, 4, 16, '2024-03-01', '2024-03-15', '2024-03-20', '2024-03-20', 'returned', 3, 'Late return - fine applicable'),
(8, 5, 19, '2024-03-15', '2024-03-29', '2024-03-28', '2024-03-28', 'returned', 3, 'On-time return'),
(8, 6, 22, '2024-04-01', '2024-04-15', NULL, NULL, 'borrowed', 3, 'Currently borrowed'),
(9, 7, 25, '2024-04-05', '2024-04-19', NULL, NULL, 'borrowed', 3, 'Currently borrowed'),
(9, 8, 28, '2024-04-10', '2024-04-24', NULL, NULL, 'borrowed', 3, 'Currently borrowed'),
(10, 9, 31, '2024-04-12', '2024-04-26', NULL, NULL, 'borrowed', 3, 'Currently borrowed'),
(10, 10, 33, '2024-04-15', '2024-04-29', NULL, NULL, 'borrowed', 3, 'Currently borrowed'),
(6, 11, 36, '2024-04-01', '2024-04-15', NULL, NULL, 'overdue', 3, 'Overdue - needs follow-up'),
(7, 12, 38, '2024-03-20', '2024-04-03', NULL, NULL, 'overdue', 3, 'Overdue - needs follow-up');

-- ============================================
-- SAMPLE FINES
-- ============================================
INSERT INTO fines (member_id, borrowing_id, amount, reason, status, paid_date) VALUES
(7, 4, 5.00, 'Late return - 5 days overdue', 'paid', '2024-03-21'),
(6, 11, 15.00, 'Overdue - currently overdue', 'pending', NULL),
(7, 12, 12.00, 'Overdue - currently overdue', 'pending', NULL);

-- ============================================
-- SAMPLE NOTIFICATIONS
-- ============================================
INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES
(6, 'Welcome to the Library', 'Welcome Alice! Your library account has been created successfully.', 'success', TRUE, '2024-02-01 09:00:00'),
(7, 'Welcome to the Library', 'Welcome Bob! Your library account has been created successfully.', 'success', TRUE, '2024-02-01 09:30:00'),
(8, 'Welcome to the Library', 'Welcome Charlie! Your library account has been created successfully.', 'success', TRUE, '2024-02-01 10:00:00'),
(6, 'Book Due Reminder', 'Harry Potter and the Philosopher''s Stone is due in 3 days.', 'warning', FALSE, '2024-01-26 08:00:00'),
(7, 'Book Overdue', 'A Game of Thrones is now overdue. Please return it or pay the fine.', 'error', FALSE, '2024-03-16 09:00:00'),
(4, 'Welcome Teacher', 'Welcome Mr. Smith! Your teacher account has been created.', 'success', TRUE, '2024-01-15 08:00:00'),
(5, 'Welcome Teacher', 'Welcome Ms. Johnson! Your teacher account has been created.', 'success', TRUE, '2024-01-15 08:30:00');

-- ============================================
-- SAMPLE ACTIVITY LOGS
-- ============================================
INSERT INTO activity_logs (user_id, action, description, ip_address, severity, created_at) VALUES
(1, 'login', 'User logged in from IP 192.168.1.1', '192.168.1.1', 'info', '2024-04-16 08:00:00'),
(1, 'add_book', 'Added Harry Potter and the Philosopher''s Stone', '192.168.1.1', 'info', '2024-04-16 08:30:00'),
(2, 'login', 'Admin user logged in', '192.168.1.2', 'info', '2024-04-16 09:00:00'),
(3, 'issue_book', 'Issued book "Harry Potter" to Alice', '192.168.1.3', 'info', '2024-04-16 09:30:00'),
(3, 'return_book', 'Book "A Game of Thrones" returned by Bob', '192.168.1.3', 'info', '2024-04-16 10:00:00'),
(3, 'generate_report', 'Generated monthly borrow report', '192.168.1.3', 'info', '2024-04-16 10:30:00'),
(4, 'login', 'Teacher login attempt', '192.168.1.4', 'info', '2024-04-16 11:00:00'),
(5, 'search', 'Searched for "mathematics"', '192.168.1.5', 'info', '2024-04-16 11:30:00'),
(6, 'borrow', 'Alice borrowed "The Fellowship of the Ring"', '192.168.1.6', 'info', '2024-04-16 13:00:00'),
(6, 'borrow', 'Alice borrowed "The Two Towers"', '192.168.1.6', 'info', '2024-04-16 13:05:00');

-- ============================================
-- SAMPLE AI RECOMMENDATIONS
-- ============================================
INSERT INTO ai_recommendations (member_id, book_id, score, recommendation_type, generated_date) VALUES
(6, 3, 0.8750, 'collaborative', '2024-04-15'),
(6, 4, 0.8234, 'content_based', '2024-04-15'),
(6, 5, 0.7890, 'popular', '2024-04-15'),
(7, 2, 0.8567, 'collaborative', '2024-04-15'),
(7, 6, 0.8123, 'frequently_together', '2024-04-15'),
(7, 7, 0.7678, 'recent', '2024-04-15'),
(8, 8, 0.8901, 'collaborative', '2024-04-15'),
(8, 9, 0.8456, 'content_based', '2024-04-15'),
(8, 10, 0.8012, 'popular', '2024-04-15'),
(9, 11, 0.8678, 'cold_start', '2024-04-15'),
(9, 12, 0.8234, 'cold_start', '2024-04-15'),
(10, 13, 0.8123, 'cold_start', '2024-04-15');