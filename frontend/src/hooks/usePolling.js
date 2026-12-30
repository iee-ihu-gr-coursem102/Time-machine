import { useEffect, useRef } from 'react';

export function usePolling(callback, intervalMs, enabled) {
  // Ref keeps the latest callback without resetting the interval on every render
  const savedCallback = useRef(callback);
  useEffect(() => {
    savedCallback.current = callback;
  }, [callback]);

  useEffect(() => {
    if (!enabled) {
      return undefined;
    }
    const id = setInterval(() => savedCallback.current(), intervalMs);
    return () => clearInterval(id);
  }, [intervalMs, enabled]);
}
