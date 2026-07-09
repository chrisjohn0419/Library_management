/*
  # Fix RLS policies for SPA compatibility

  ## Problems
  1. `is_librarian()` checks JWT `role` claim which is always 'authenticated' 
     in Supabase Auth — it never returns 'admin'/'librarian'. Need to check
     the public.users table instead.
  2. `current_user_id()` returns public.users.id (bigserial) correctly by
     matching email, but `is_librarian()` needs to do the same lookup.
  3. users UPDATE policy compares auth.uid() (UUID) with users.id (bigserial)
     which never matches. Need to match by email instead.
  4. borrow_transactions INSERT requires librarian_id = current_user_id(),
     which is correct, but the function can only be called by postgres/service_role
     now (we revoked EXECUTE from authenticated). Need to make these functions
     callable by authenticated again, but without SECURITY DEFINER exposure.

  ## Solution
  - Rewrite is_librarian() as SECURITY INVOKER with search_path=''
    that checks public.users.role
  - Rewrite current_user_id() as SECURITY INVOKER with search_path=''
  - Grant EXECUTE back to authenticated only
  - Fix users UPDATE policy to match by email
  - Fix borrow_transactions and fines policies that depend on these functions
*/

-- Rewrite functions as SECURITY INVOKER (safe, no privilege escalation risk)
CREATE OR REPLACE FUNCTION public.current_user_id()
RETURNS bigint
LANGUAGE sql
STABLE
SECURITY INVOKER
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
SECURITY INVOKER
SET search_path = ''
AS $$
  SELECT COALESCE(
    (SELECT role FROM public.users
     WHERE email = (SELECT email FROM auth.users WHERE id = auth.uid())
     LIMIT 1),
    ''
  ) IN ('admin', 'librarian');
$$;

-- Grant EXECUTE to authenticated only (not anon, not PUBLIC)
GRANT EXECUTE ON FUNCTION public.current_user_id() TO authenticated;
GRANT EXECUTE ON FUNCTION public.is_librarian() TO authenticated;

-- Fix users UPDATE policy: match by email instead of auth.uid() = id
DROP POLICY IF EXISTS "Users can update their own record" ON public.users;
CREATE POLICY "Users can update their own record"
  ON public.users FOR UPDATE TO authenticated
  USING (email = (SELECT email FROM auth.users WHERE id = auth.uid()))
  WITH CHECK (email = (SELECT email FROM auth.users WHERE id = auth.uid()));
