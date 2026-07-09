/*
  # Revoke PUBLIC EXECUTE on SECURITY DEFINER helper functions

  ## Problem
  Revoking from `anon` and `authenticated` was insufficient because both
  roles inherit EXECUTE through the `PUBLIC` grant. The functions remain
  callable via `/rest/v1/rpc/` by any role.

  ## Solution
  Revoke EXECUTE from `PUBLIC` entirely, then explicitly re-grant only to
  the roles that need it: `postgres` (owner) and `service_role` (backend).
  RLS policies run as the table owner (postgres), so they are unaffected.
*/

REVOKE EXECUTE ON FUNCTION public.current_user_id() FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION public.is_librarian() FROM PUBLIC;

GRANT EXECUTE ON FUNCTION public.current_user_id() TO postgres, service_role;
GRANT EXECUTE ON FUNCTION public.is_librarian() TO postgres, service_role;
