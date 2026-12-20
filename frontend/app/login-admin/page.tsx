import { LoginForm } from '../../src/components/LoginForm';

/** Administrator login: Supabase only (client accounts are refused on the server). Form shared with /login. */
export default function AdminLoginPage() {
  return <LoginForm portal="admin" />;
}
