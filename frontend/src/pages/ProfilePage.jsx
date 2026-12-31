import { useAuth } from '../auth/useAuth';
import { api } from '../api/api';
import { useApi } from '../hooks/useApi';
import { text } from '../i18n/el';
import PlayerDot from '../components/PlayerDot';
import AccountCard from './profile/AccountCard';
import RecordsCard from './profile/RecordsCard';
import HistoryTable from './profile/HistoryTable';
import FavoritesGallery from './profile/FavoritesGallery';

function ProfileHeader({ user }) {
  return (
    <div className="profile-header">
      <p className="eyebrow">{text.profile.eyebrow}</p>
      <h1><PlayerDot color={user.color} /> {user.name}</h1>
      <p className="muted">{user.email}</p>
    </div>
  );
}

export default function ProfilePage() {
  const { user } = useAuth();
  const stats = useApi(api.myStats);
  return (
    <section className="profile">
      <ProfileHeader user={user} />
      <div className="two-columns">
        <AccountCard user={user} />
        {stats.data && <RecordsCard stats={stats.data} />}
      </div>
      <HistoryTable />
      <FavoritesGallery />
    </section>
  );
}
