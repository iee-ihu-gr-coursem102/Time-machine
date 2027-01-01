import { useState } from 'react';
import { thumbnailUrl } from '../../api/api';
import { text } from '../../i18n/el';
import { formatNumber } from '../../utils/format';
import ErrorMessage from '../../components/ErrorMessage';

function AddButton({ item, photos }) {
  const [error, setError] = useState(null);
  if (photos.has(item.europeanaId)) {
    return <span className="tag">{text.packPhotos.inPack}</span>;
  }
  const add = () => photos.add(item.europeanaId).catch(setError);
  return (
    <>
      <button type="button" className="primary small" onClick={add} disabled={photos.busy}>{text.packPhotos.add}</button>
      <ErrorMessage error={error} />
    </>
  );
}

function ResultCard({ item, photos }) {
  const origin = [item.provider, item.country].filter(Boolean).join(' · ');
  return (
    <article className="fav-card">
      <img src={thumbnailUrl(item.imageUrl)} alt={item.title} loading="lazy" />
      <div className="fav-info">
        <strong className="fav-year">{item.year}</strong>
        <h3 title={item.title}>{item.title}</h3>
        <p className="sub">{origin}</p>
        <a className="link" href={item.europeanaUrl} target="_blank" rel="noopener noreferrer">{text.reveal.europeana}</a>
      </div>
      <AddButton item={item} photos={photos} />
    </article>
  );
}

function MoreButton({ search }) {
  if (!search.nextCursor) {
    return null;
  }
  return <button type="button" className="ghost wide" onClick={search.more} disabled={search.searching}>{text.search.more}</button>;
}

export default function SearchResults({ search, photos }) {
  if (!search.hasSearched) {
    return null;
  }
  if (search.items.length === 0 && !search.searching) {
    return <p className="muted">{text.search.noResults}</p>;
  }
  return (
    <>
      <p className="muted">{formatNumber(search.total)} {text.search.found}</p>
      <div className="gallery">{search.items.map((item) => <ResultCard key={item.europeanaId} item={item} photos={photos} />)}</div>
      <MoreButton search={search} />
    </>
  );
}
