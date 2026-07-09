/*
  # Fix RLS helper functions to use SECURITY DEFINER

  ## Problem
  The functions `is_librarian()` and `current_user_id()` were changed to
  SECURITY INVOKER, but the `authenticated` role cannot read `auth.users.email`.
  This means every RLS policy that calls `is_librarian()` or `current_user_id()`
  always evaluates to false/NULL, blocking all INSERT/UPDATE/DELETE operations.

  ## Solution
  Switch back to SECURITY DEFINER with search_path="" (safe pattern).
  SECURITY DEFINER lets the function run as the table owner (postgres) who
  CAN read auth.users. The empty search_path prevents search path injection.

  EXECUTE is granted only to `authenticated` (not `anon`/PUBLIC), so the
  original security concern (anon calling these functions) is still addressed.

  Also fix DELETE policies that check `auth.jwt() ->> 'role' = 'admin'` —
  Supabase Auth JWT role is always 'authenticated', never 'admin'. Replace
  with `is_librarian()` which checks the public.users table.
*/

-- Rewrite functions as SECURITY DEFINER (required because authenticated
-- cannot read auth.users.email)
CREATE OR REPLACE FUNCTION public.current_user_id()
RETURNS bigint
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = ''
AS $$
  SELECT id FROM public.users
  WHERE email = (SELECT email FROM auth.users WHERE id = auth.uid())
  LIMIT 1;
$$;

CREATE OR REPLACE FUNCTION public.is_librarian()
RETURNS boolean
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = ''
AS $$
  SELECT COALESCE(
    (SELECT role FROM public.users
     WHERE email = (SELECT email FROM auth.users WHERE id = auth.uid())
     LIMIT 1),
    ''
  ) IN ('admin', 'librarian');
$$;

-- EXECUTE already granted to authenticated from the previous migration

-- Fix DELETE policies: replace auth.jwt() ->> 'role' = 'admin' with is_librarian()

-- Authors DELETE
DROP POLICY IF EXISTS "Admins can delete authors" ON public.authors;
CREATE POLICY "Librarians can delete authors"
  ON public.authors FOR DELETE TO authenticated
  USING (is_librarian());

-- Books DELETE
DROP POLICY IF EXISTS "Admins can delete books" ON public.books;
CREATE POLICY "Librarians can delete books"
  ON public.books FOR DELETE TO authenticated
  USING (is_librarian());

-- Categories DELETE
DROP POLICY IF EXISTS "Admins can delete categories" ON public.categories;
CREATE POLICY "Librarians can delete categories"
  ON public.categories FOR DELETE TO authenticated
  USING (is_librarian());

-- Fix Students INSERT/UPDATE: same issue — auth.jwt() ->> 'role' never equals 'admin'
DROP POLICY IF EXISTS "Admins can insert students" ON public.students;
CREATE POLICY "Librarians can insert students"
  ON public.students FOR INSERT TO authenticated
  WITH CHECK (is_librarian());

DROP POLICY IF EXISTS "Admins can update students" ON public.students;
CREATE POLICY "Librarians can update students"
  ON public.students FOR UPDATE TO authenticated
  USING (is_librarian())
  WITH CHECK (is_librarian());

-- Add missing Students DELETE policy
CREATE POLICY "Librarians can delete students"
  ON public.students FOR DELETE TO authenticated
  USING (is_librarian());
