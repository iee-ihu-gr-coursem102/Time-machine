import { useEffect, useState } from 'react';

export function useApi(loader) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    loader()
      .then(setData)
      .catch(setError)
      .finally(() => setLoading(false));
  }, [loader]);

  return { data, loading, error };
}
