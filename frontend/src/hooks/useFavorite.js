import { useState } from 'react';
import { api } from '../api/api';

export function useFavorite(photoId, initial) {
  const [isFavorite, setIsFavorite] = useState(initial);
  const [sending, setSending] = useState(false);
  const [failed, setFailed] = useState(false);

  const toggle = () => {
    setSending(true);
    setFailed(false);
    const call = isFavorite ? api.removeFavorite : api.addFavorite;
    call(photoId)
      .then((data) => setIsFavorite(data.isFavorite))
      .catch(() => setFailed(true))
      .finally(() => setSending(false));
  };

  return { isFavorite, sending, failed, toggle };
}
