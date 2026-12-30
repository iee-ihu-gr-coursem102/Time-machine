import { useState } from 'react';
import { START_YEAR } from '../utils/years';
import { text } from '../i18n/el';
import PhotoFrame from './PhotoFrame';
import CountdownBar from './CountdownBar';
import YearPicker from './YearPicker';
import PlayerList from './PlayerList';

function GuessForm({ onGuess }) {
  const [year, setYear] = useState(START_YEAR);
  const [sending, setSending] = useState(false);
  const lock = () => {
    setSending(true);
    onGuess(year).finally(() => setSending(false));
  };
  return (
    <>
      <YearPicker year={year} onChange={setYear} />
      <button className="primary wide" onClick={lock} disabled={sending}>{text.round.lock}</button>
      <p className="hint">{text.round.tip}</p>
    </>
  );
}

function WaitingOthers({ game }) {
  return (
    <>
      <div className="waiting">
        <span>{text.round.yourAnswer}</span>
        <strong>{game.round.myGuess}</strong>
        <span>{text.round.waitingOthers}</span>
      </div>
      <PlayerList players={game.players.filter((p) => !p.hasLeft)} showAnswered />
    </>
  );
}

export default function RoundView({ game, onGuess }) {
  const label = `${text.round.round} ${game.currentRound} / ${game.totalRounds}`;
  return (
    <section className="round">
      <PhotoFrame imageUrl={game.round.imageUrl} />
      <aside className="card panel">
        <CountdownBar game={game} label={label} totalSeconds={game.roundSeconds} />
        {game.round.myGuess === null ? <GuessForm onGuess={onGuess} /> : <WaitingOthers game={game} />}
      </aside>
    </section>
  );
}
