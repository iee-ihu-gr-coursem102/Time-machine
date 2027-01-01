import { useCallback } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { api } from '../api/api';
import { useApi } from '../hooks/useApi';
import { usePackPhotos } from '../hooks/usePackPhotos';
import { text } from '../i18n/el';
import Loading from '../components/Loading';
import ErrorMessage from '../components/ErrorMessage';
import PackForm from './packs/PackForm';
import EuropeanaSearch from './packs/EuropeanaSearch';
import PackPhotos from './packs/PackPhotos';

const NEW_PACK = { title: '', description: '', is_public: false };

function EditHeader({ title }) {
  return (
    <div className="profile-header">
      <Link className="link" to="/packs">{text.packs.back}</Link>
      <h1>{title}</h1>
    </div>
  );
}

function NewPack() {
  const navigate = useNavigate();
  const create = (values) => api.createPack(values).then((data) => navigate(`/packs/${data.pack.id}/edit`));
  return (
    <section className="profile">
      <EditHeader title={text.packs.newTitle} />
      <div className="card"><PackForm initial={NEW_PACK} submitLabel={text.packs.createButton} onSubmit={create} /></div>
    </section>
  );
}

function DeleteButton({ packId }) {
  const navigate = useNavigate();
  const remove = () => {
    if (window.confirm(text.packs.confirmDelete)) {
      api.deletePack(packId).then(() => navigate('/packs'));
    }
  };
  return <button type="button" className="ghost small" onClick={remove}>{text.packs.delete}</button>;
}

function PackDetails({ pack }) {
  const initial = { title: pack.title, description: pack.description, is_public: pack.isPublic };
  return (
    <div className="card stack">
      <PackForm initial={initial} submitLabel={text.packs.save} onSubmit={(values) => api.updatePack(pack.id, values)} />
      <DeleteButton packId={pack.id} />
    </div>
  );
}

function PackWorkspace({ pack }) {
  const photos = usePackPhotos(pack.id);
  return (
    <>
      <PackDetails pack={pack} />
      <PackPhotos photos={photos} />
      <EuropeanaSearch photos={photos} />
    </>
  );
}

function PackEditor({ pack }) {
  if (!pack.canEdit) {
    return <p className="alert">{text.packs.notYours}</p>;
  }
  return <PackWorkspace pack={pack} />;
}

function EditPack({ packId }) {
  // useCallback prevents useApi from refetching on every render
  const { data, loading, error } = useApi(useCallback(() => api.getPack(packId), [packId]));
  return (
    <section className="profile">
      <EditHeader title={text.packs.editTitle} />
      {loading && <Loading />}
      <ErrorMessage error={error} />
      {data && <PackEditor pack={data.pack} />}
    </section>
  );
}

export default function PackEditPage() {
  const { id } = useParams();
  return id ? <EditPack packId={id} /> : <NewPack />;
}
