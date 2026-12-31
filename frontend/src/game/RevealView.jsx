import { text } from '../i18n/el';
import PhotoFrame from './PhotoFrame';
import CountdownBar from './CountdownBar';
import Timeline from './Timeline';
import ResultsList from './ResultsList';
import PhotoMeta from './PhotoMeta';

const REVEAL_SECONDS = 15;

function NextButton({ game, onNext }) {
  if (!game.isHost) {
    return null;
  }
  const isLastRound = game.currentRound === game.totalRounds;
  const label = isLastRound ? text.reveal.results : text.reveal.next;
  return <button className="primary wide" onClick={onNext}>{label}</button>;
}

function ActualYear({ year }) {
  return (
    <div className="actual">
      <span className="muted">{text.reveal.photoIsFrom}</span>
      <strong className="actual-year">{year}</strong>
    </div>
  );
}

function RevealPanel({ game, onNext }) {
  const reveal = game.reveal;
  const label = `${text.round.round} ${game.currentRound} / ${game.totalRounds} · ${text.reveal.title}`;
  return (
    <aside className="card panel">
      <CountdownBar game={game} label={label} totalSeconds={REVEAL_SECONDS} />
      <ActualYear year={reveal.year} />
      <Timeline year={reveal.year} results={reveal.results} />
      <ResultsList results={reveal.results} />
      <NextButton game={game} onNext={onNext} />
      <PhotoMeta reveal={reveal} />
    </aside>
  );
}

export default function RevealView({ game, onNext }) {
  return (
    <section className="round">
      <PhotoFrame imageUrl={game.round.imageUrl} />
      <RevealPanel game={game} onNext={onNext} />
    </section>
  );
}
