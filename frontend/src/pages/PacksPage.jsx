import { Link } from 'react-router-dom';
import { api } from '../api/api';
import { useApi } from '../hooks/useApi';
import { text } from '../i18n/el';
import { formatDate } from '../utils/format';
import Loading from '../components/Loading';
import ErrorMessage from '../components/ErrorMessage';

function PacksHeader() {
  return (
    <div className="profile-header page-head">
      <div>
        <p className="eyebrow">{text.packs.eyebrow}</p>
        <h1>{text.packs.title}</h1>
        <p className="muted">{text.packs.intro}</p>
      </div>
      <Link className="button-link primary" to="/packs/new">{text.packs.create}</Link>
    </div>
  );
}

function PackRow({ pack }) {
  return (
    <tr>
      <td><strong>{pack.title}</strong></td>
      <td><span className="tag">{pack.isPublic ? text.packs.public : text.packs.private}</span></td>
      <td>{pack.photoCount} {text.packs.photos}</td>
      <td>{formatDate(pack.updatedAt)}</td>
      <td><Link className="link" to={`/packs/${pack.id}/edit`}>{text.packs.edit}</Link></td>
    </tr>
  );
}

function PacksTable({ packs }) {
  if (packs.length === 0) {
    return <p className="muted">{text.packs.empty}</p>;
  }
  return (
    <table>
      <thead>
        <tr><th>{text.packs.name}</th><th></th><th></th><th>{text.packs.updated}</th><th></th></tr>
      </thead>
      <tbody>{packs.map((pack) => <PackRow key={pack.id} pack={pack} />)}</tbody>
    </table>
  );
}

export default function PacksPage() {
  const { data, loading, error } = useApi(api.myPacks);
  return (
    <section className="profile">
      <PacksHeader />
      <div className="card table-wrap">
        {loading && <Loading />}
        <ErrorMessage error={error} />
        {data && <PacksTable packs={data.packs} />}
      </div>
    </section>
  );
}
