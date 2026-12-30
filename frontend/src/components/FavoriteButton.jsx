import { useFavorite } from '../hooks/useFavorite';
import { text } from '../i18n/el';

function StarIcon({ filled }) {
  return (
    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"
      fill={filled ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="2">
      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
    </svg>
  );
}

function buttonHint(favorite) {
  if (favorite.failed) {
    return text.favorites.error;
  }
  return favorite.isFavorite ? text.favorites.savedHint : text.favorites.saveHint;
}

export default function FavoriteButton({ photoId, initial, compact = false }) {
  const favorite = useFavorite(photoId, initial);
  const className = `fav-button${favorite.isFavorite ? ' is-favorite' : ''}${compact ? ' compact' : ''}`;
  const label = favorite.isFavorite ? text.favorites.saved : text.favorites.save;
  return (
    <button type="button" className={className} onClick={favorite.toggle} disabled={favorite.sending}
      aria-pressed={favorite.isFavorite} aria-label={buttonHint(favorite)} title={buttonHint(favorite)}>
      <StarIcon filled={favorite.isFavorite} />
      {!compact && <span>{label}</span>}
    </button>
  );
}
