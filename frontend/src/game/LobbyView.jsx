import { useState } from 'react';
import { BASE } from '../api/http';
import { text } from '../i18n/el';
import PlayerList from './PlayerList';

function CopyLinkButton({ code }) {
  const [copied, setCopied] = useState(false);
  const copy = () => {
    navigator.clipboard.writeText(`${window.location.origin}${BASE}/g/${code}`).then(() => setCopied(true));
  };
  return <button className="ghost small" onClick={copy}>{copied ? text.lobby.copied : text.lobby.copyLink}</button>;
}

function StartArea({ game, playerCount, onStart }) {
  const [starting, setStarting] = useState(false);
  if (!game.isHost) {
    return <p className="muted">{text.lobby.waitingHost}</p>;
  }
  const notEnough = game.mode === 'multi' && playerCount < 2;
  const start = () => {
    setStarting(true);
    onStart().finally(() => setStarting(false));
  };
  const button = <button className="primary wide" onClick={start} disabled={starting || notEnough}>{starting ? text.lobby.starting : text.lobby.start}</button>;
  return notEnough ? <><p className="muted">{text.lobby.needPlayers}</p>{button}</> : button;
}

function LobbyHeader({ game }) {
  if (game.mode === 'solo') {
    return <p className="eyebrow">{text.lobby.soloReady}</p>;
  }
  return (
    <>
      <p className="eyebrow">{text.lobby.shareCode}</p>
      <p className="game-code">{game.code}</p>
      <div><CopyLinkButton code={game.code} /></div>
    </>
  );
}

export default function LobbyView({ game, onStart, onLeave }) {
  const activePlayers = game.players.filter((p) => !p.hasLeft);
  return (
    <section className="card lobby-card">
      <LobbyHeader game={game} />
      <h2>{text.lobby.players} ({activePlayers.length})</h2>
      <PlayerList players={activePlayers} />
      <StartArea game={game} playerCount={activePlayers.length} onStart={onStart} />
      <button className="ghost small" onClick={onLeave}>{text.lobby.leave}</button>
    </section>
  );
}
