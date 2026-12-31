import { useEffect, useState } from 'react';
import { api } from '../api/api';

function usePhotoList(packId) {
  const [list, setList] = useState({ photos: [], minPhotos: 5 });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  useEffect(() => {
    api.packPhotos(packId).then(setList).catch(setError);
  }, [packId]);
  const save = (promise) => {
    setBusy(true);
    setError(null);
    return promise.then(setList).finally(() => setBusy(false));
  };
  return { ...list, busy, error, setError, save };
}

export function usePackPhotos(packId) {
  const list = usePhotoList(packId);
  return {
    ...list,
    has: (europeanaId) => list.photos.some((photo) => photo.europeanaId === europeanaId),
    // add() intentionally lets errors reject to the clicked SearchResults card
    add: (europeanaId) => list.save(api.addPackPhoto(packId, europeanaId)),
    remove: (photoId) => list.save(api.removePackPhoto(packId, photoId)).catch(list.setError),
    move: (photoId, direction) => list.save(api.movePackPhoto(packId, photoId, direction)).catch(list.setError),
  };
}
