-- Demo data for local testing and screenshots. DO NOT load this on a production system:
-- it creates accounts with publicly documented passwords.
--   admin     / Admin@12345     (role: admin)
--   librarian / Admin@12345     (role: librarian)
--   riya      / Student@12345   (role: student)
--   aman      / Student@12345   (role: student)
--   drsingh   / Student@12345   (role: faculty)
USE library_v2;

INSERT INTO users (role_id, full_name, username, email, password_hash, department, semester) VALUES
((SELECT id FROM roles WHERE name='admin'),     'Library Admin',  'admin',     'admin@example.com',     '$2y$10$i44yq5aIaAwdMGVQeErVOu8UGnzsWkfMQF21sPl8/4eZKIME8CZa.', NULL,  NULL),
((SELECT id FROM roles WHERE name='librarian'), 'Head Librarian', 'librarian', 'librarian@example.com', '$2y$10$i44yq5aIaAwdMGVQeErVOu8UGnzsWkfMQF21sPl8/4eZKIME8CZa.', NULL,  NULL),
((SELECT id FROM roles WHERE name='student'),   'Riya Sharma',    'riya',      'riya@example.com',      '$2y$10$inRv9qLcB4iOJPuQD9/mYuIawf3uzRjqWutNBFIhagRlvaTweOwBa', 'BCA', '4'),
((SELECT id FROM roles WHERE name='student'),   'Aman Verma',     'aman',      'aman@example.com',      '$2y$10$inRv9qLcB4iOJPuQD9/mYuIawf3uzRjqWutNBFIhagRlvaTweOwBa', 'BCA', '2'),
((SELECT id FROM roles WHERE name='faculty'),   'Dr. Singh',      'drsingh',   'drsingh@example.com',   '$2y$10$inRv9qLcB4iOJPuQD9/mYuIawf3uzRjqWutNBFIhagRlvaTweOwBa', 'Computer Applications', NULL);

INSERT INTO categories (name) VALUES ('Computer Science'), ('Mathematics'), ('Programming'), ('Fiction'), ('Reference');

INSERT INTO books (category_id, title, author, isbn, publisher, published_year, edition, language, format, description, course_tag, genre_tag) VALUES
((SELECT id FROM categories WHERE name='Computer Science'), 'Introduction to Algorithms',      'Thomas H. Cormen',  '9780262046305', 'MIT Press',        2022, '4th', 'English', 'print', 'Comprehensive introduction to modern algorithms.',   'BCA',  'Algorithms'),
((SELECT id FROM categories WHERE name='Computer Science'), 'Computer Networks',               'Andrew S. Tanenbaum','9780132126953','Pearson',          2010, '5th', 'English', 'print', 'Classic text on networking fundamentals.',           'BCA',  'Networking'),
((SELECT id FROM categories WHERE name='Programming'),      'Head First Java',                 'Kathy Sierra',      '9781491910771', 'O''Reilly',        2022, '3rd', 'English', 'print', 'Beginner-friendly Java programming.',                'BCA',  'Java'),
((SELECT id FROM categories WHERE name='Programming'),      'Clean Code',                      'Robert C. Martin',  '9780132350884', 'Prentice Hall',    2008, '1st', 'English', 'print', 'A handbook of agile software craftsmanship.',        'BCA',  'Software Engineering'),
((SELECT id FROM categories WHERE name='Programming'),      'PHP and MySQL Web Development',   'Luke Welling',      '9780321833877', 'Addison-Wesley',   2016, '5th', 'English', 'print', 'Building dynamic web applications.',                 'BCA',  'Web'),
((SELECT id FROM categories WHERE name='Mathematics'),      'Discrete Mathematics and Its Applications','Kenneth H. Rosen','9781259676512','McGraw-Hill', 2018, '8th', 'English', 'print', 'Foundations for computer science.',                'BCA',  'Maths'),
((SELECT id FROM categories WHERE name='Computer Science'), 'Computer Vision: Algorithms and Applications','Richard Szeliski','9783030343712','Springer', 2022, '2nd', 'English', 'print', 'Overview of computer vision techniques.',         'BCA',  'Vision'),
((SELECT id FROM categories WHERE name='Fiction'),          'The Alchemist',                   'Paulo Coelho',      '9780062315007', 'HarperOne',        2014, '25th','English', 'print', 'A fable about following your dream.',                NULL,   'Fiction');

-- two physical copies of every book (accession numbers are unique per copy)
INSERT INTO book_copies (book_id, accession_no, shelf_location)
SELECT b.id, CONCAT('ACC-', LPAD(b.id, 3, '0'), '-', n.n), CONCAT('Shelf ', CHAR(64 + b.id), n.n)
FROM books b CROSS JOIN (SELECT 1 AS n UNION SELECT 2) n;

-- demo circulation: one overdue loan (fine will show), one normal loan, one returned late with a fine
INSERT INTO issues (copy_id, user_id, issued_by, issue_date, due_date, return_date, fine_amount, status)
SELECT c.id, (SELECT id FROM users WHERE username='riya'), (SELECT id FROM users WHERE username='librarian'),
       DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL, 0, 'issued'
FROM book_copies c WHERE c.accession_no = 'ACC-001-1';
INSERT INTO issues (copy_id, user_id, issued_by, issue_date, due_date, return_date, fine_amount, status)
SELECT c.id, (SELECT id FROM users WHERE username='riya'), (SELECT id FROM users WHERE username='librarian'),
       DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), NULL, 0, 'issued'
FROM book_copies c WHERE c.accession_no = 'ACC-003-1';
INSERT INTO issues (copy_id, user_id, issued_by, issue_date, due_date, return_date, fine_amount, status)
SELECT c.id, (SELECT id FROM users WHERE username='aman'), (SELECT id FROM users WHERE username='librarian'),
       DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), 15.00, 'returned'
FROM book_copies c WHERE c.accession_no = 'ACC-004-1';

-- keep copy status consistent with open loans
UPDATE book_copies SET status = 'issued' WHERE accession_no IN ('ACC-001-1', 'ACC-003-1');

INSERT INTO announcements (title, message, created_by) VALUES
('Welcome to Library V2', 'Browse the catalogue, request books and track your due dates from your dashboard.', (SELECT id FROM users WHERE username='admin'));
