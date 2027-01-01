import { useCallback, useState } from 'react';
import { api } from '../api/api';
import { useAuth } from '../auth/useAuth';
import { useApi } from '../hooks/useApi';
import { text } from '../i18n/el';
import Loading from '../components/Loading';
import ErrorMessage from '../components/ErrorMessage';
import UserRow from './admin/UserRow';

function SearchForm({ onSearch }) {
  const [value, setValue] = useState('');
  const submit = (event) => {
    event.preventDefault();
    onSearch(value.trim());
  };
  return (
    <form className="search-row" onSubmit={submit}>
      <input type="text" value={value} onChange={(event) => setValue(event.target.value)} placeholder={text.admin.search} aria-label={text.admin.search} />
      <button className="primary">{text.admin.searchButton}</button>
    </form>
  );
}

function UsersTable({ users, myId, onError }) {
  if (users.length === 0) {
    return <p className="muted">{text.admin.noUsers}</p>;
  }
  return (
    <table>
      <thead>
        <tr><th>{text.admin.name}</th><th>{text.admin.email}</th><th>{text.admin.role}</th><th>{text.admin.status}</th><th></th></tr>
      </thead>
      <tbody>{users.map((user) => <UserRow key={user.id} user={user} isMe={user.id === myId} onError={onError} />)}</tbody>
    </table>
  );
}

function AdminHeader() {
  return (
    <div className="profile-header"><p className="eyebrow">{text.admin.eyebrow}</p><h1>{text.admin.usersTitle}</h1></div>
  );
}

export default function AdminUsersPage() {
  const { user } = useAuth();
  const [query, setQuery] = useState('');
  const [actionError, setActionError] = useState(null);
  // useCallback prevents useApi from refetching unless query changes
  const { data, loading, error } = useApi(useCallback(() => api.adminUsers(query), [query]));
  return (
    <section className="profile">
      <AdminHeader />
      <SearchForm onSearch={setQuery} />
      <ErrorMessage error={error || actionError} />
      <div className="card table-wrap">{loading ? <Loading /> : data && <UsersTable users={data.users} myId={user.id} onError={setActionError} />}</div>
    </section>
  );
}
