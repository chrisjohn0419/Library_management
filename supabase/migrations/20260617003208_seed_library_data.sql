/*
  # Seed data for Library Management System

  Creates initial librarian user, categories, authors, books, and students
  so the application is usable immediately after deployment.
*/

-- Insert categories
INSERT INTO categories (name, slug, description, color, is_active) VALUES
  ('Fiction', 'fiction', 'Fictional literature and novels', '#3B82F6', true),
  ('Science', 'science', 'Science and technology books', '#10B981', true),
  ('History', 'history', 'Historical books and references', '#F59E0B', true),
  ('Mathematics', 'mathematics', 'Math textbooks and references', '#8B5CF6', true),
  ('Literature', 'literature', 'Classic and contemporary literature', '#EC4899', true),
  ('Computer Science', 'computer-science', 'Programming and CS references', '#06B6D4', true)
ON CONFLICT (name) DO NOTHING;

-- Insert authors
INSERT INTO authors (name, email, bio, nationality) VALUES
  ('John Smith', 'john.smith@email.com', 'Award-winning fiction author', 'American'),
  ('Maria Garcia', 'maria.garcia@email.com', 'Renowned science writer', 'Filipino'),
  ('David Chen', 'david.chen@email.com', 'Computer science professor and author', 'Chinese'),
  ('Ana Reyes', 'ana.reyes@email.com', 'History professor and author', 'Filipino'),
  ('Robert Brown', 'robert.brown@email.com', 'Mathematics textbook author', 'British')
ON CONFLICT DO NOTHING;

-- Insert books
INSERT INTO books (category_id, author_id, title, isbn, publisher, publication_year, description, total_copies, available_copies, status, location) VALUES
  ((SELECT id FROM categories WHERE slug='fiction'), (SELECT id FROM authors WHERE name='John Smith'), 'The Great Adventure', '978-1-234567-01-1', 'Academic Press', 2023, 'An exciting adventure novel for young readers', 5, 4, 'available', 'Shelf A-1'),
  ((SELECT id FROM categories WHERE slug='science'), (SELECT id FROM authors WHERE name='Maria Garcia'), 'Understanding Physics', '978-1-234567-02-2', 'Science Publishers', 2022, 'Comprehensive physics textbook', 3, 3, 'available', 'Shelf B-2'),
  ((SELECT id FROM categories WHERE slug='computer-science'), (SELECT id FROM authors WHERE name='David Chen'), 'Programming Fundamentals', '978-1-234567-03-3', 'Tech Books Inc', 2024, 'Introduction to programming concepts', 4, 3, 'available', 'Shelf C-1'),
  ((SELECT id FROM categories WHERE slug='history'), (SELECT id FROM authors WHERE name='Ana Reyes'), 'Philippine History', '978-1-234567-04-4', 'National Press', 2021, 'Comprehensive Philippine history reference', 6, 6, 'available', 'Shelf D-3'),
  ((SELECT id FROM categories WHERE slug='mathematics'), (SELECT id FROM authors WHERE name='Robert Brown'), 'Calculus Made Easy', '978-1-234567-05-5', 'Math World', 2023, 'Simplified calculus for students', 4, 4, 'available', 'Shelf E-1'),
  ((SELECT id FROM categories WHERE slug='literature'), (SELECT id FROM authors WHERE name='John Smith'), 'Poetry Collection', '978-1-234567-06-6', 'Literary Press', 2022, 'Selected poems from various authors', 3, 2, 'available', 'Shelf A-3'),
  ((SELECT id FROM categories WHERE slug='science'), (SELECT id FROM authors WHERE name='Maria Garcia'), 'Chemistry Basics', '978-1-234567-07-7', 'Science Publishers', 2023, 'Fundamental chemistry concepts', 5, 5, 'available', 'Shelf B-1'),
  ((SELECT id FROM categories WHERE slug='computer-science'), (SELECT id FROM authors WHERE name='David Chen'), 'Data Structures', '978-1-234567-08-8', 'Tech Books Inc', 2024, 'Advanced data structures and algorithms', 3, 3, 'available', 'Shelf C-2')
ON CONFLICT (isbn) DO NOTHING;

-- Insert sample students
INSERT INTO students (student_id, first_name, last_name, middle_name, email, phone, course, program, year_level, enrollment_status, section) VALUES
  ('2024-0001', 'Juan', 'Dela Cruz', 'Santos', 'juan.delacruz@student.edu', '09171234567', 'BSIT', 'Bachelor of Science in Information Technology', 2, 'active', 'A'),
  ('2024-0002', 'Maria', 'Santos', 'Cruz', 'maria.santos@student.edu', '09172345678', 'BSCS', 'Bachelor of Science in Computer Science', 3, 'active', 'B'),
  ('2024-0003', 'Pedro', 'Reyes', 'Garcia', 'pedro.reyes@student.edu', '09173456789', 'BSBA', 'Bachelor of Science in Business Administration', 1, 'active', 'A'),
  ('2024-0004', 'Ana', 'Lim', 'Tan', 'ana.lim@student.edu', '09174567890', 'BSN', 'Bachelor of Science in Nursing', 4, 'active', 'C'),
  ('2024-0005', 'Jose', 'Rizal', 'Protasio', 'jose.rizal@student.edu', '09175678901', 'AB Literature', 'Bachelor of Arts in Literature', 2, 'active', 'A')
ON CONFLICT (student_id) DO NOTHING;
