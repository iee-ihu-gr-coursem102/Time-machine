import { useCallback, useEffect, useState } from 'react';
import { api } from '../api/api';
import { usePolling } from './usePolling';

const FINAL_STATUSES = ['finished', 'abandoned'];

function pollInterval(game) {
  return game && game.status === 'waiting' ? 2000 : 1000;
}

function withClockOffset(data) {
  return { ...data, clockOffset: data.serverTime - Date.now() };
}

function makeActions(code, setGame, setActionError) {
  const run = (promise) => {
    setActionError(null);
    return promise.then((data) => setGame(withClockOffset(data))).catch(setActionError);
  };
  return {
    start: () => run(api.startGame(code)),
    guess: (year) => run(api.sendGuess(code, year)),
    next: () => run(api.nextRound(code)),
    leave: () => api.leaveGame(code),
  };
}

export function useGameState(code) {
  const [game, setGame] = useState(null);
  const [loadError, setLoadError] = useState(null);
  const [actionError, setActionError] = useState(null);

  const refresh = useCallback(() => api.gameState(code).then((data) => setGame(withClockOffset(data))), [code]);

  useEffect(() => {
    api.joinGame(code).then(refresh).catch(setLoadError);
  }, [code, refresh]);

  const polling = game !== null && !FINAL_STATUSES.includes(game.status);
  // Ignore transient network errors during polling; the next tick will retry
  usePolling(() => refresh().catch(() => {}), pollInterval(game), polling);

  return { game, loadError, actionError, actions: makeActions(code, setGame, setActionError) };
}
