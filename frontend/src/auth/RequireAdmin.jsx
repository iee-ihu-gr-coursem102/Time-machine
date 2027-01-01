import { useAuth } from './useAuth';
import { text } from '../i18n/el';

// UI guard only; backend enforces 403 on all /api/admin/* endpoints
export default function RequireAdmin({ children }) {
  const { user } = useAuth();
  if (user.role !== 'admin') {
    return <p className="alert">{text.errors.adminOnly}</p>;
  }
  return children;
}
