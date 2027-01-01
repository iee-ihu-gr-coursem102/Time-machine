import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { AuthProvider } from './auth/AuthContext';
import RequireAuth from './auth/RequireAuth';
import RequireAdmin from './auth/RequireAdmin';
import Layout from './components/Layout';
import HomePage from './pages/HomePage';
import LoginPage from './pages/LoginPage';
import RegisterPage from './pages/RegisterPage';
import NewGamePage from './pages/NewGamePage';
import JoinPage from './pages/JoinPage';
import GamePage from './pages/GamePage';
import ProfilePage from './pages/ProfilePage';
import StatsPage from './pages/StatsPage';
import PacksPage from './pages/PacksPage';
import PackEditPage from './pages/PackEditPage';
import AdminUsersPage from './pages/AdminUsersPage';
import NotFoundPage from './pages/NotFoundPage';

const PROTECTED_PAGES = [
  { path: '/play/new', page: <NewGamePage /> },
  { path: '/join', page: <JoinPage /> },
  { path: '/g/:code', page: <GamePage /> },
  { path: '/profile', page: <ProfilePage /> },
  { path: '/stats', page: <StatsPage /> },
  { path: '/packs', page: <PacksPage /> },
  { path: '/packs/new', page: <PackEditPage /> },
  { path: '/packs/:id/edit', page: <PackEditPage /> },
  { path: '/admin/users', page: <RequireAdmin><AdminUsersPage /></RequireAdmin> },
];

function AppRoutes() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route path="/" element={<HomePage />} />
        <Route path="/login" element={<LoginPage />} />
        <Route path="/register" element={<RegisterPage />} />
        {PROTECTED_PAGES.map(({ path, page }) => (
          <Route key={path} path={path} element={<RequireAuth>{page}</RequireAuth>} />
        ))}
        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  );
}

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter basename={import.meta.env.BASE_URL}>
        <AppRoutes />
      </BrowserRouter>
    </AuthProvider>
  );
}
