import { distanceText } from '../utils/years';
import { text } from '../i18n/el';
import PlayerDot from '../components/PlayerDot';

function describe(result) {
  if (result.guessedYear === null) {
    return text.reveal.noAnswer;
  }
  return `${text.reveal.said} ${result.guessedYear} · ${distanceText(result.diff, text.reveal)}`;
}

export default function ResultsList({ results }) {
  return (
    <ul className="results">
      {results.map((result) => (
        <li key={result.userId}>
          <PlayerDot color={result.color} />
          <div><strong>{result.name}</strong><div className="sub">{describe(result)}</div></div>
          <span className="pts">+{result.points}</span>
        </li>
      ))}
    </ul>
  );
}
