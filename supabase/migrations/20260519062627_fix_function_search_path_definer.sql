/*
  # Fix Mutable Search Path on Helper Functions

  ## Problem
  `public.is_librarian()` and `public.current_user_id()` are flagged as having
  role-mutable search paths. While `search_path = ''` was set previously, the
  functions also need `SECURITY DEFINER` to fully lock down the search path
  against manipulation.

  ## Solution
  Recreate both functions with:
  - `SECURITY DEFINER` — function executes as owner, not caller
  - `SET search_path = ''` — empty search path prevents resolution of
    unqualified names through manipulation
  - All object references fully qualified (public.users, auth.users, auth.uid)

  ## Changes
  - `public.current_user_id()`: add SECURITY DEFINER
  - `public.is_librarian()`: add SECURITY DEFINER
*/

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
  SELECT COALESCE(auth.jwt()->>'role', '') IN ('admin', 'librarian');
$$;
