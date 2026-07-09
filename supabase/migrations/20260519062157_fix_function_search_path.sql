/*
  # Fix Mutable Search Path on Helper Functions

  ## Problem
  `public.is_librarian()` and `public.current_user_id()` have role-mutable
  search paths, which allows an attacker to manipulate the search_path to
  resolve malicious schema objects instead of the intended ones.

  ## Solution
  Set `search_path = ''` on both functions. This forces all schema
  references to be fully qualified, preventing search path injection.

  ## Changes
  - `public.current_user_id()`: add `search_path = ''`, fully qualify
    `public.users` and `auth.users` references
  - `public.is_librarian()`: add `search_path = ''`
*/

CREATE OR REPLACE FUNCTION public.current_user_id()
RETURNS bigint
LANGUAGE sql
STABLE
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
SET search_path = ''
AS $$
  SELECT COALESCE(auth.jwt()->>'role', '') IN ('admin', 'librarian');
$$;
