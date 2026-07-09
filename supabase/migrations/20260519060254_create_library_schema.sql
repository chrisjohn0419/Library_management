/*
  # Library Management System — Complete Database Schema

  ## Overview
  Full schema for a school library management system that integrates with an
  existing student enrollment database.

  ## Tables Created
  1. **users** — Librarians and admin accounts
  2. **categories** — Book categories (Fiction, Science, etc.)
  3. **authors** — Book authors
  4. **books** — Book catalog with inventory tracking
  5. **students** — Local fallback/cache for student data (primary source = student_db)
  6. **borrow_transactions** — Borrow/return records linking students to books
  7. **fines** — Overdue fine tracking per transaction
  8. **activity_logs** — Audit trail for all librarian actions

  ## Security
  - RLS enabled on all tables
  - All data restricted to authenticated users
  - Students table readable by authenticated users (librarians searching students)
  - Books/categories/authors readable by authenticated users
  - Transactions and fines restricted to librarians (authenticated)
*/

-- Users (librarians/admins)
CREATE TABLE IF NOT EXISTS users (
  id bigserial PRIMARY KEY,
  name varchar(255) NOT NULL,
  email varchar(255) UNIQUE NOT NULL,
  email_verified_at timestamptz,
  password varchar(255) NOT NULL,
  role varchar(20) DEFAULT 'librarian' CHECK (role IN ('admin', 'librarian')),
  employee_id varchar(100) UNIQUE,
  phone varchar(20),
  avatar varchar(500),
  is_active boolean DEFAULT true,
  remember_token varchar(100),
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE users ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view users"
  ON users FOR SELECT TO authenticated
  USING (true);

CREATE POLICY "Users can update their own record"
  ON users FOR UPDATE TO authenticated
  USING (auth.uid()::text = id::text)
  WITH CHECK (auth.uid()::text = id::text);

-- Categories
CREATE TABLE IF NOT EXISTS categories (
  id bigserial PRIMARY KEY,
  name varchar(100) UNIQUE NOT NULL,
  slug varchar(120) UNIQUE NOT NULL,
  description text,
  color varchar(7) DEFAULT '#3B82F6',
  is_active boolean DEFAULT true,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE categories ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view categories"
  ON categories FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert categories"
  ON categories FOR INSERT TO authenticated WITH CHECK (true);

CREATE POLICY "Authenticated users can update categories"
  ON categories FOR UPDATE TO authenticated USING (true) WITH CHECK (true);

CREATE POLICY "Authenticated users can delete categories"
  ON categories FOR DELETE TO authenticated USING (true);

-- Authors
CREATE TABLE IF NOT EXISTS authors (
  id bigserial PRIMARY KEY,
  name varchar(255) NOT NULL,
  email varchar(255),
  bio text,
  nationality varchar(100),
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE authors ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view authors"
  ON authors FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert authors"
  ON authors FOR INSERT TO authenticated WITH CHECK (true);

CREATE POLICY "Authenticated users can update authors"
  ON authors FOR UPDATE TO authenticated USING (true) WITH CHECK (true);

CREATE POLICY "Authenticated users can delete authors"
  ON authors FOR DELETE TO authenticated USING (true);

-- Books
CREATE TABLE IF NOT EXISTS books (
  id bigserial PRIMARY KEY,
  category_id bigint NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  author_id bigint NOT NULL REFERENCES authors(id) ON DELETE RESTRICT,
  title varchar(255) NOT NULL,
  isbn varchar(50) UNIQUE,
  publisher varchar(255),
  publication_year smallint,
  description text,
  cover_image varchar(500),
  barcode varchar(100) UNIQUE,
  total_copies integer DEFAULT 1,
  available_copies integer DEFAULT 1,
  status varchar(20) DEFAULT 'available' CHECK (status IN ('available', 'unavailable')),
  location varchar(100),
  deleted_at timestamptz,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_books_title ON books(title);
CREATE INDEX IF NOT EXISTS idx_books_isbn ON books(isbn);
CREATE INDEX IF NOT EXISTS idx_books_available ON books(available_copies);

ALTER TABLE books ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view books"
  ON books FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert books"
  ON books FOR INSERT TO authenticated WITH CHECK (true);

CREATE POLICY "Authenticated users can update books"
  ON books FOR UPDATE TO authenticated USING (true) WITH CHECK (true);

CREATE POLICY "Authenticated users can delete books"
  ON books FOR DELETE TO authenticated USING (true);

-- Students (local cache / fallback table)
CREATE TABLE IF NOT EXISTS students (
  id bigserial PRIMARY KEY,
  student_id varchar(50) UNIQUE NOT NULL,
  first_name varchar(100) NOT NULL,
  last_name varchar(100) NOT NULL,
  middle_name varchar(100),
  email varchar(255),
  phone varchar(20),
  course varchar(255),
  program varchar(255),
  year_level smallint,
  enrollment_status varchar(20) DEFAULT 'active'
    CHECK (enrollment_status IN ('active', 'inactive', 'graduated', 'dropped')),
  section varchar(50),
  photo varchar(500),
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_students_name ON students(first_name, last_name);
CREATE INDEX IF NOT EXISTS idx_students_status ON students(enrollment_status);
CREATE INDEX IF NOT EXISTS idx_students_sid ON students(student_id);

ALTER TABLE students ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view students"
  ON students FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert students"
  ON students FOR INSERT TO authenticated WITH CHECK (true);

CREATE POLICY "Authenticated users can update students"
  ON students FOR UPDATE TO authenticated USING (true) WITH CHECK (true);

-- Borrow Transactions
CREATE TABLE IF NOT EXISTS borrow_transactions (
  id bigserial PRIMARY KEY,
  student_id bigint NOT NULL,
  book_id bigint NOT NULL REFERENCES books(id) ON DELETE RESTRICT,
  librarian_id bigint NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  transaction_code varchar(100) UNIQUE NOT NULL,
  borrowed_date date NOT NULL,
  due_date date NOT NULL,
  returned_date date,
  status varchar(20) DEFAULT 'borrowed'
    CHECK (status IN ('borrowed', 'returned', 'overdue', 'lost')),
  remarks text,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_bt_student ON borrow_transactions(student_id, status);
CREATE INDEX IF NOT EXISTS idx_bt_book ON borrow_transactions(book_id, status);
CREATE INDEX IF NOT EXISTS idx_bt_due ON borrow_transactions(due_date);

ALTER TABLE borrow_transactions ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view transactions"
  ON borrow_transactions FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert transactions"
  ON borrow_transactions FOR INSERT TO authenticated WITH CHECK (true);

CREATE POLICY "Authenticated users can update transactions"
  ON borrow_transactions FOR UPDATE TO authenticated USING (true) WITH CHECK (true);

-- Fines
CREATE TABLE IF NOT EXISTS fines (
  id bigserial PRIMARY KEY,
  transaction_id bigint NOT NULL REFERENCES borrow_transactions(id) ON DELETE CASCADE,
  student_id bigint NOT NULL,
  amount decimal(10,2) NOT NULL,
  overdue_days integer NOT NULL,
  status varchar(20) DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'waived')),
  processed_by bigint REFERENCES users(id) ON DELETE SET NULL,
  paid_at timestamptz,
  notes text,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_fines_student ON fines(student_id, status);

ALTER TABLE fines ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view fines"
  ON fines FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert fines"
  ON fines FOR INSERT TO authenticated WITH CHECK (true);

CREATE POLICY "Authenticated users can update fines"
  ON fines FOR UPDATE TO authenticated USING (true) WITH CHECK (true);

-- Activity Logs
CREATE TABLE IF NOT EXISTS activity_logs (
  id bigserial PRIMARY KEY,
  user_id bigint REFERENCES users(id) ON DELETE SET NULL,
  action varchar(100) NOT NULL,
  model_type varchar(200),
  model_id bigint,
  description text NOT NULL,
  old_values jsonb,
  new_values jsonb,
  ip_address varchar(45),
  user_agent text,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_logs_model ON activity_logs(model_type, model_id);
CREATE INDEX IF NOT EXISTS idx_logs_user ON activity_logs(user_id);

ALTER TABLE activity_logs ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Authenticated users can view logs"
  ON activity_logs FOR SELECT TO authenticated USING (true);

CREATE POLICY "Authenticated users can insert logs"
  ON activity_logs FOR INSERT TO authenticated WITH CHECK (true);

-- Sample categories data
INSERT INTO categories (name, slug, description, color) VALUES
  ('Fiction', 'fiction', 'Fictional literature and novels', '#3B82F6'),
  ('Science', 'science', 'Natural and applied sciences', '#10B981'),
  ('History', 'history', 'Historical accounts and biographies', '#F59E0B'),
  ('Technology', 'technology', 'Computing, programming, and technology', '#0EA5E9'),
  ('Mathematics', 'mathematics', 'Pure and applied mathematics', '#EF4444'),
  ('Philosophy', 'philosophy', 'Philosophy and ethics', '#8B5CF6'),
  ('Literature', 'literature', 'Classic and contemporary literature', '#EC4899'),
  ('Reference', 'reference', 'Encyclopedias, dictionaries, and references', '#64748B')
ON CONFLICT (name) DO NOTHING;

-- Sample authors
INSERT INTO authors (name, nationality, bio) VALUES
  ('José Rizal', 'Filipino', 'National hero of the Philippines'),
  ('Nick Joaquin', 'Filipino', 'National Artist for Literature'),
  ('F. Sionil José', 'Filipino', 'Most widely read Filipino author'),
  ('George Orwell', 'British', 'Author of 1984 and Animal Farm'),
  ('Stephen Hawking', 'British', 'Theoretical physicist and cosmologist'),
  ('Robert C. Martin', 'American', 'Software engineer and author of Clean Code'),
  ('Donald Knuth', 'American', 'Computer scientist and author of TAOCP'),
  ('Yuval Noah Harari', 'Israeli', 'Historian and author of Sapiens')
ON CONFLICT DO NOTHING;

-- Sample students
INSERT INTO students (student_id, first_name, last_name, course, year_level, enrollment_status, section, email) VALUES
  ('2024-001', 'Juan', 'Dela Cruz', 'BS Computer Science', 2, 'active', 'A', 'juan.delacruz@school.edu'),
  ('2024-002', 'Maria', 'Garcia', 'BS Information Technology', 3, 'active', 'B', 'maria.garcia@school.edu'),
  ('2024-003', 'Pedro', 'Reyes', 'BS Education', 1, 'active', 'A', 'pedro.reyes@school.edu'),
  ('2024-004', 'Ana', 'Santos', 'BS Nursing', 4, 'active', 'C', 'ana.santos@school.edu'),
  ('2024-005', 'Carlos', 'Bautista', 'BS Engineering', 2, 'active', 'B', 'carlos.bautista@school.edu'),
  ('2023-010', 'Rosa', 'Mendoza', 'BS Computer Science', 3, 'inactive', 'A', 'rosa.mendoza@school.edu'),
  ('2024-006', 'Jose', 'Ramos', 'BS Information Technology', 1, 'active', 'A', 'jose.ramos@school.edu'),
  ('2024-007', 'Elena', 'Torres', 'BS Education', 2, 'active', 'B', 'elena.torres@school.edu')
ON CONFLICT (student_id) DO NOTHING;
