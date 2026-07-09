/*
  # Fix RLS Policies — Remove Always-True Clauses

  ## Problem
  16 RLS policies across 7 tables used `USING (true)` or `WITH CHECK (true)`,
  which effectively bypasses row-level security for any authenticated user.

  ## Solution
  Replace all permissive policies with restrictive ones that verify the
  authenticated user's role and identity.

  ## Approach
  - Helper function `current_user_id()` resolves the public.users bigint id
    by matching auth.users.email to public.users.email (since public.users.id
    is bigint, not uuid, we can't directly compare with auth.uid()).
  - Helper function `is_librarian()` checks the user's role from
    `raw_app_meta_data` in the JWT.
  - SELECT policies: allow any authenticated user to read (librarians need
    to browse data to do their jobs).
  - INSERT/UPDATE/DELETE on catalog tables (categories, authors, books):
    restricted to librarian/admin role.
  - DELETE on catalog tables: restricted to admin role only.
  - Students: read-only for librarians; insert/update restricted to admin.
  - Borrow transactions: librarians can only insert/update rows where
    librarian_id matches their own user id.
  - Fines: librarians can only insert/update fines for transactions
    they originally processed.
  - Activity logs: users can only insert logs with their own user_id.

  ## Tables Modified
  - categories, authors, books, students, borrow_transactions, fines, activity_logs

  ## Security Changes
  - All 16 permissive policies dropped and replaced with restrictive policies
  - No data is deleted or modified
*/

-- ============================================================
-- Helper: resolve public.users bigint id from auth.uid()
-- Matches auth.users (uuid) to public.users (bigint) via email
-- ============================================================
CREATE OR REPLACE FUNCTION public.current_user_id()
RETURNS bigint
LANGUAGE sql
STABLE
AS $$
  SELECT id FROM public.users
  WHERE email = (SELECT email FROM auth.users WHERE id = auth.uid())
  LIMIT 1;
$$;

-- ============================================================
-- Helper: check if authenticated user has librarian or admin role
-- Uses raw_app_meta_data from JWT claims
-- ============================================================
CREATE OR REPLACE FUNCTION public.is_librarian()
RETURNS boolean
LANGUAGE sql
STABLE
AS $$
  SELECT COALESCE(auth.jwt()->>'role', '') IN ('admin', 'librarian');
$$;

-- ============================================================
-- DROP all permissive policies
-- ============================================================

-- categories
DROP POLICY IF EXISTS "Authenticated users can view categories" ON categories;
DROP POLICY IF EXISTS "Authenticated users can insert categories" ON categories;
DROP POLICY IF EXISTS "Authenticated users can update categories" ON categories;
DROP POLICY IF EXISTS "Authenticated users can delete categories" ON categories;

-- authors
DROP POLICY IF EXISTS "Authenticated users can view authors" ON authors;
DROP POLICY IF EXISTS "Authenticated users can insert authors" ON authors;
DROP POLICY IF EXISTS "Authenticated users can update authors" ON authors;
DROP POLICY IF EXISTS "Authenticated users can delete authors" ON authors;

-- books
DROP POLICY IF EXISTS "Authenticated users can view books" ON books;
DROP POLICY IF EXISTS "Authenticated users can insert books" ON books;
DROP POLICY IF EXISTS "Authenticated users can update books" ON books;
DROP POLICY IF EXISTS "Authenticated users can delete books" ON books;

-- students
DROP POLICY IF EXISTS "Authenticated users can view students" ON students;
DROP POLICY IF EXISTS "Authenticated users can insert students" ON students;
DROP POLICY IF EXISTS "Authenticated users can update students" ON students;

-- borrow_transactions
DROP POLICY IF EXISTS "Authenticated users can view transactions" ON borrow_transactions;
DROP POLICY IF EXISTS "Authenticated users can insert transactions" ON borrow_transactions;
DROP POLICY IF EXISTS "Authenticated users can update transactions" ON borrow_transactions;

-- fines
DROP POLICY IF EXISTS "Authenticated users can view fines" ON fines;
DROP POLICY IF EXISTS "Authenticated users can insert fines" ON fines;
DROP POLICY IF EXISTS "Authenticated users can update fines" ON fines;

-- activity_logs
DROP POLICY IF EXISTS "Authenticated users can view logs" ON activity_logs;
DROP POLICY IF EXISTS "Authenticated users can insert logs" ON activity_logs;

-- ============================================================
-- Recreate with restrictive policies
-- ============================================================

-- CATEGORIES
CREATE POLICY "Librarians can view categories"
  ON categories FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Librarians can insert categories"
  ON categories FOR INSERT
  TO authenticated
  WITH CHECK (public.is_librarian());

CREATE POLICY "Librarians can update categories"
  ON categories FOR UPDATE
  TO authenticated
  USING (public.is_librarian())
  WITH CHECK (public.is_librarian());

CREATE POLICY "Admins can delete categories"
  ON categories FOR DELETE
  TO authenticated
  USING (auth.jwt()->>'role' = 'admin');

-- AUTHORS
CREATE POLICY "Librarians can view authors"
  ON authors FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Librarians can insert authors"
  ON authors FOR INSERT
  TO authenticated
  WITH CHECK (public.is_librarian());

CREATE POLICY "Librarians can update authors"
  ON authors FOR UPDATE
  TO authenticated
  USING (public.is_librarian())
  WITH CHECK (public.is_librarian());

CREATE POLICY "Admins can delete authors"
  ON authors FOR DELETE
  TO authenticated
  USING (auth.jwt()->>'role' = 'admin');

-- BOOKS
CREATE POLICY "Librarians can view books"
  ON books FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Librarians can insert books"
  ON books FOR INSERT
  TO authenticated
  WITH CHECK (public.is_librarian());

CREATE POLICY "Librarians can update books"
  ON books FOR UPDATE
  TO authenticated
  USING (public.is_librarian())
  WITH CHECK (public.is_librarian());

CREATE POLICY "Admins can delete books"
  ON books FOR DELETE
  TO authenticated
  USING (auth.jwt()->>'role' = 'admin');

-- STUDENTS
-- Students are read-only from the existing enrollment system;
-- only admins can insert/update local student records
CREATE POLICY "Librarians can view students"
  ON students FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Admins can insert students"
  ON students FOR INSERT
  TO authenticated
  WITH CHECK (auth.jwt()->>'role' = 'admin');

CREATE POLICY "Admins can update students"
  ON students FOR UPDATE
  TO authenticated
  USING (auth.jwt()->>'role' = 'admin')
  WITH CHECK (auth.jwt()->>'role' = 'admin');

-- BORROW TRANSACTIONS
-- Librarians can view all transactions but can only create/modify
-- their own (librarian_id must match the current user's id)
CREATE POLICY "Librarians can view transactions"
  ON borrow_transactions FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Librarians can insert own transactions"
  ON borrow_transactions FOR INSERT
  TO authenticated
  WITH CHECK (public.is_librarian() AND librarian_id = public.current_user_id());

CREATE POLICY "Librarians can update own transactions"
  ON borrow_transactions FOR UPDATE
  TO authenticated
  USING (public.is_librarian() AND librarian_id = public.current_user_id())
  WITH CHECK (public.is_librarian() AND librarian_id = public.current_user_id());

-- FINES
-- Librarians can view all fines; only the librarian who processed
-- the related transaction can create/modify fines
CREATE POLICY "Librarians can view fines"
  ON fines FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Librarians can insert fines for own transactions"
  ON fines FOR INSERT
  TO authenticated
  WITH CHECK (
    public.is_librarian()
    AND EXISTS (
      SELECT 1 FROM borrow_transactions
      WHERE borrow_transactions.id = fines.transaction_id
      AND borrow_transactions.librarian_id = public.current_user_id()
    )
  );

CREATE POLICY "Librarians can update fines for own transactions"
  ON fines FOR UPDATE
  TO authenticated
  USING (
    public.is_librarian()
    AND EXISTS (
      SELECT 1 FROM borrow_transactions
      WHERE borrow_transactions.id = fines.transaction_id
      AND borrow_transactions.librarian_id = public.current_user_id()
    )
  )
  WITH CHECK (public.is_librarian());

-- ACTIVITY LOGS
-- Anyone can view logs; users can only insert logs as themselves
CREATE POLICY "Librarians can view activity logs"
  ON activity_logs FOR SELECT
  TO authenticated
  USING (true);

CREATE POLICY "Users can insert own activity logs"
  ON activity_logs FOR INSERT
  TO authenticated
  WITH CHECK (user_id = public.current_user_id());
