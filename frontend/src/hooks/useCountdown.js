import { useEffect, useState } from 'react';

// Compensates for client/server clock skew using clockOffset = serverTime - Date.now()
export function secondsLeft(phaseEndsAt, clockOffset, nowMs) {
  if (!phaseEndsAt) {
    return 0;
  }
  return Math.max(0, Math.ceil((phaseEndsAt - (nowMs + clockOffset)) / 1000));
}

export function useCountdown(phaseEndsAt, clockOffset) {
  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    const id = setInterval(() => setNow(Date.now()), 250);
    return () => clearInterval(id);
  }, []);

  return secondsLeft(phaseEndsAt, clockOffset || 0, now);
}
