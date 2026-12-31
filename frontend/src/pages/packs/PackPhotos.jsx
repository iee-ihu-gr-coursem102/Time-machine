import { thumbnailUrl } from '../../api/api';
import { text } from '../../i18n/el';
import ErrorMessage from '../../components/ErrorMessage';

function RowButtons({ photo, index, photos }) {
  const last = index === photos.photos.length - 1;
  return (
    <div className="pack-photo-actions">
      <button type="button" className="ghost small" title={text.packPhotos.up} aria-label={text.packPhotos.up}
        disabled={photos.busy || index === 0} onClick={() => photos.move(photo.id, 'up')}>↑</button>
      <button type="button" className="ghost small" title={text.packPhotos.down} aria-label={text.packPhotos.down}
        disabled={photos.busy || last} onClick={() => photos.move(photo.id, 'down')}>↓</button>
      <button type="button" className="ghost small" title={text.packPhotos.remove} aria-label={text.packPhotos.remove}
        disabled={photos.busy} onClick={() => photos.remove(photo.id)}>✕</button>
    </div>
  );
}

function PhotoRow({ photo, index, photos }) {
  return (
    <li className="pack-photo">
      <span className="pack-photo-number">{index + 1}</span>
      <img src={thumbnailUrl(photo.imageUrl)} alt={photo.title} loading="lazy" />
      <div className="pack-photo-info" title={photo.title}>
        <strong>{photo.year}</strong>{photo.title}
        {!photo.active && <span className="tag">{text.packPhotos.inactive}</span>}
      </div>
      <RowButtons photo={photo} index={index} photos={photos} />
    </li>
  );
}

function PlayableStatus({ photos }) {
  if (photos.photos.length >= photos.minPhotos) {
    return <p className="success">{text.packPhotos.ready}</p>;
  }
  return <p className="muted">{text.packPhotos.needMore} {photos.minPhotos} {text.packPhotos.photos}. {text.packPhotos.now} {photos.photos.length}.</p>;
}

export default function PackPhotos({ photos }) {
  return (
    <div className="card stack">
      <h2>{text.packPhotos.title} ({photos.photos.length})</h2>
      <PlayableStatus photos={photos} />
      <ErrorMessage error={photos.error} />
      {photos.photos.length === 0 && <p className="muted">{text.packPhotos.empty}</p>}
      <ol className="pack-photos">
        {photos.photos.map((photo, index) => <PhotoRow key={photo.id} photo={photo} index={index} photos={photos} />)}
      </ol>
    </div>
  );
}
