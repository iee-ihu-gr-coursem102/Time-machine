import { useCountdown } from '../hooks/useCountdown';
import { text } from '../i18n/el';

export default function CountdownBar({ game, label, totalSeconds }) {
  const left = useCountdown(game.phaseEndsAt, game.clockOffset);
  const percent = Math.min(100, (left / totalSeconds) * 100);
  return (
    <div className={left <= 10 ? 'countdown urgent' : 'countdown'}>
      <div className="countdown-text">
        <span>{label}</span>
        <span>{left} {text.round.secondsLeft}</span>
      </div>
      <div className="countdown-track"><div className="countdown-fill" style={{ width: `${percent}%` }} /></div>
    </div>
  );
}
