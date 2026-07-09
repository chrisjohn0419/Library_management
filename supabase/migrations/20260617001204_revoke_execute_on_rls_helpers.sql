/*
  # Revoke EXECUTE on SECURITY DEFINER helper functions

  ## Problem
  `public.current_user_id()` and `public.is_librarian()` are SECURITY DEFINER
  functions that can be called directly via `/rest/v1/rpc/` by both `anon` and
  `authenticated` roles. These are internal RLS helpers and should not be
  exposed through the API.

  ## Solution
  Revoke EXECUTE from `anon` and `authenticated` on both functions.
  By default, PostgreSQL grants EXECUTE to PUBLIC, which includes all roles.
  Only the function owner (postgres) should be able to execute these.
*/

REVOKE EXECUTE ON FUNCTION public.current_user_id() FROM anon, authenticated;
REVOKE EXECUTE ON FUNCTION public.is_librarian() FROM anon, authenticated;
