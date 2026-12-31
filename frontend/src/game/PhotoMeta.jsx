import { text } from '../i18n/el';
import FavoriteButton from '../components/FavoriteButton';
import ReportButton from '../components/ReportButton';

const MAX_TITLE = 160;

export default function PhotoMeta({ reveal }) {
  const title = reveal.title.length > MAX_TITLE ? `${reveal.title.slice(0, MAX_TITLE - 3)}…` : reveal.title;
  const origin = [reveal.provider, reveal.country].filter(Boolean).join(' · ');
  return (
    <div className="meta">
      <h3>{title}</h3>
      <p>{origin}</p>
      <a href={reveal.europeanaUrl} target="_blank" rel="noopener noreferrer">{text.reveal.europeana}</a>
      {/* key resets local favorite/report state whenever the photo changes */}
      <FavoriteButton key={reveal.photoId} photoId={reveal.photoId} initial={reveal.isFavorite} />
      <ReportButton key={`report-${reveal.photoId}`} photoId={reveal.photoId} />
    </div>
  );
}
