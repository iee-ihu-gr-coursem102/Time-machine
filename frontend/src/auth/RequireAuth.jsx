import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from './useAuth';
import Loading from '../components/Loading';

export default function RequireAuth({ children }) {
  const { user, checking } = useAuth();
  const location = useLocation();

  if (checking) {
    return <Loading />;
  }
  if (!user) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  }
  return children;
}
