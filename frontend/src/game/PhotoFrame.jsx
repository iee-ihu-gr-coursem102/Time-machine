import { useState } from 'react';
import { BASE } from '../api/http';
import { text } from '../i18n/el';

export default function PhotoFrame({ imageUrl }) {
  const [zoomed, setZoomed] = useState(false);
  return (
    <figure className={zoomed ? 'photo zoomed' : 'photo'} onClick={() => setZoomed(!zoomed)}>
      <img src={`${BASE}${imageUrl}`} alt={text.round.photoAlt} />
      <figcaption>{text.round.zoomHint}</figcaption>
    </figure>
  );
}
