import { Link } from 'react-router-dom';
import { text } from '../i18n/el';
import PlayerDot from '../components/PlayerDot';
import RoundsTable from './RoundsTable';

function Ranking({ players }) {
  const sorted = [...players].sort((a, b) => a.rank - b.rank);
  return (
    <ol className="ranking">
      {sorted.map((player) => (
        <li key={player.id}>
          <span className="pos">{player.rank}.</span>
          <PlayerDot color={player.color} />
          <strong>{player.name}</strong>
          <span className="pts">{player.score}</span>
        </li>
      ))}
    </ol>
  );
}

function FinalHero({ players }) {
  const winner = players.find((player) => player.rank === 1);
  return (
    <div className="final-hero">
      <p className="eyebrow">{text.final.eyebrow}</p>
      <h1>{winner ? `${winner.name} — ${text.final.winner}` : text.final.eyebrow}</h1>
      <Ranking players={players} />
    </div>
  );
}

function recordMessage(solo) {
  if (solo.previousBest === null) {
    return text.final.firstRecord;
  }
  if (solo.score > solo.previousBest) {
    return `${text.final.newRecord} (${solo.previousBest}).`;
  }
  if (solo.score === solo.previousBest) {
    return `${text.final.sameRecord} (${solo.previousBest}).`;
  }
  return `${text.final.noRecord} (${solo.previousBest}). ${text.final.tryAgain}`;
}

function SoloHero({ solo, totalRounds }) {
  return (
    <div className="final-hero">
      <p className="eyebrow">{text.final.yourScore}</p>
      <h1>{solo.score} {text.final.pointsIn} {totalRounds} {text.final.roundsWord}</h1>
      <p className={solo.isNewRecord ? 'record new' : 'record'}>{recordMessage(solo)}</p>
    </div>
  );
}

export default function FinalView({ game }) {
  const solo = game.final.solo;
  return (
    <section className="final">
      {solo ? <SoloHero solo={solo} totalRounds={game.totalRounds} /> : <FinalHero players={game.players} />}
      <RoundsTable code={game.code} rounds={game.final.rounds} />
      <div className="final-actions">
        <Link className="button-link primary" to="/play/new">{text.final.playAgain}</Link>
        <Link className="button-link" to="/">{text.final.home}</Link>
      </div>
    </section>
  );
}
