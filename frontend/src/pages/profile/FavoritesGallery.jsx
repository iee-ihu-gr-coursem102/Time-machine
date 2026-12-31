import { useState } from 'react';
import { api } from '../../api/api';
import { useApi } from '../../hooks/useApi';
import { text } from '../../i18n/el';
import Loading from '../../components/Loading';
import ErrorMessage from '../../components/ErrorMessage';
import FavoriteCard from './FavoriteCard';

function GalleryGrid({ favorites, onRemove }) {
  if (favorites.length === 0) {
    return <p className="muted">{text.favorites.empty}</p>;
  }
  return (
    <div className="gallery">
      {favorites.map((favorite) => <FavoriteCard key={favorite.photoId} favorite={favorite} onRemove={onRemove} />)}
    </div>
  );
}

export default function FavoritesGallery() {
  const { data, loading, error } = useApi(api.favorites);
  const [removedIds, setRemovedIds] = useState([]);
  const handleRemove = (photoId) => api.removeFavorite(photoId).then(() => setRemovedIds((ids) => [...ids, photoId]));

  if (loading) return <Loading />;
  if (error) return <ErrorMessage error={error} />;
  const favorites = data.favorites.filter((favorite) => !removedIds.includes(favorite.photoId));
  return (
    <div className="card gallery-wrap">
      <h2>{text.favorites.title} <span className="muted">({favorites.length})</span></h2>
      <GalleryGrid favorites={favorites} onRemove={handleRemove} />
    </div>
  );
}
