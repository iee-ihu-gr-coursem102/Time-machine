import { useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth/useAuth';
import { text } from '../i18n/el';
import PlayerDot from './PlayerDot';

function UserMenu({ user, onLogout, onPick }) {
  return (
    <nav className="nav" onClick={onPick}>
      <NavLink to="/play/new">{text.nav.newGame}</NavLink>
      <NavLink to="/join">{text.nav.join}</NavLink>
      <NavLink to="/packs">{text.nav.packs}</NavLink>
      <NavLink to="/stats">{text.nav.stats}</NavLink>
      {user.role === 'admin' && <NavLink to="/admin/users">{text.nav.admin}</NavLink>}
      <Link className="chip" to="/profile" title={text.nav.profile}><PlayerDot color={user.color} /> {user.name}</Link>
      <button className="ghost small" onClick={onLogout}>{text.nav.logout}</button>
    </nav>
  );
}

function GuestMenu({ onPick }) {
  return (
    <nav className="nav" onClick={onPick}>
      <NavLink to="/login">{text.nav.login}</NavLink>
      <NavLink to="/register">{text.nav.register}</NavLink>
    </nav>
  );
}

function MenuButton({ open, onToggle }) {
  return (
    <button className="menu-button ghost small" onClick={onToggle} aria-expanded={open} aria-label={text.nav.menu}>
      {open ? '✕' : '☰'}
    </button>
  );
}

function BrandIcon() {
  return (
    <svg className="brand-mark" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"
      fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round">
      <path d="M5 2h14M5 22h14" />
      <path d="M6 2v4a6 6 0 0 0 6 6 6 6 0 0 0 6-6V2" />
      <path d="M6 22v-4a6 6 0 0 1 6-6 6 6 0 0 1 6 6v4" />
    </svg>
  );
}

export default function TopBar() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [menuOpen, setMenuOpen] = useState(false);
  const closeMenu = () => setMenuOpen(false);
  const handleLogout = () => logout().then(() => navigate('/'));
  return (
    <header className={menuOpen ? 'topbar menu-open' : 'topbar'}>
      <div className="brand"><Link to="/" onClick={closeMenu}><BrandIcon /> {text.appName}</Link></div>
      <MenuButton open={menuOpen} onToggle={() => setMenuOpen(!menuOpen)} />
      {user ? <UserMenu user={user} onLogout={handleLogout} onPick={closeMenu} /> : <GuestMenu onPick={closeMenu} />}
    </header>
  );
}
