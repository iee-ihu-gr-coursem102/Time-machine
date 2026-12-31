import { MAX_YEAR, MIN_YEAR, yearToPercent } from '../utils/years';

export default function Timeline({ year, results }) {
  const answered = results.filter((result) => result.guessedYear !== null);
  return (
    <div className="timeline">
      <div className="bar" />
      <span className="truth" style={{ left: `${yearToPercent(year)}%` }} />
      {answered.map((result) => (
        <span key={result.userId} className="marker" title={`${result.name}: ${result.guessedYear}`}
          style={{ left: `${yearToPercent(result.guessedYear)}%`, '--c': result.color }} />
      ))}
      <span className="end start">{MIN_YEAR}</span>
      <span className="end finish">{MAX_YEAR}</span>
    </div>
  );
}
