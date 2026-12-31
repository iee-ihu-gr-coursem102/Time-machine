import { BASE } from '../../api/http';
import { text } from '../../i18n/el';

function CardInfo({ favorite }) {
  const origin = [favorite.provider, favorite.country].filter(Boolean).join(' · ');
  return (
    <div className="fav-info">
      <strong className="fav-year">{favorite.year}</strong>
      <h3 title={favorite.title}>{favorite.title}</h3>
      <p className="sub">{origin}</p>
      <a className="link" href={favorite.europeanaUrl} target="_blank" rel="noopener noreferrer">{text.reveal.europeana}</a>
    </div>
  );
}

export default function FavoriteCard({ favorite, onRemove }) {
  const imageUrl = `${BASE}${favorite.imageUrl}`;
  return (
    <article className="fav-card">
      <a href={imageUrl} target="_blank" rel="noopener noreferrer" title={text.favorites.openImage}>
        <img src={imageUrl} alt={favorite.title} loading="lazy" />
      </a>
      <CardInfo favorite={favorite} />
      <button type="button" className="ghost small" onClick={() => onRemove(favorite.photoId)}>{text.favorites.remove}</button>
    </article>
  );
}
