import { LoginForm } from '../../src/components/LoginForm';

/** Client portal login. The form is shared with /login-admin (src/components/LoginForm.tsx). */
export default function LoginPage() {
  return <LoginForm portal="client" />;
}
