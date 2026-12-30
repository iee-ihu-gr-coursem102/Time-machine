import { MAX_YEAR, MIN_YEAR, clampYear, yearToPercent } from '../utils/years';
import { text } from '../i18n/el';

const TICKS = [1850, 1875, 1900, 1925, 1950, 1975, 1999];
const NUDGES = [-10, -1, 1, 10];

function Ticks() {
  return (
    <div className="ticks">
      {TICKS.map((year) => <span key={year} style={{ left: `${yearToPercent(year)}%` }}>{year}</span>)}
    </div>
  );
}

function Nudges({ year, onChange }) {
  return (
    <div className="nudges">
      {NUDGES.map((delta) => (
        <button key={delta} type="button" className="ghost small" onClick={() => onChange(clampYear(year + delta))}>
          {delta > 0 ? `+${delta}` : `−${Math.abs(delta)}`}
        </button>
      ))}
    </div>
  );
}

export default function YearPicker({ year, onChange }) {
  return (
    <>
      <output className="year-display">{year}</output>
      <input className="year-slider" type="range" min={MIN_YEAR} max={MAX_YEAR} value={year} aria-label={text.round.yearLabel}
        onChange={(event) => onChange(clampYear(Number(event.target.value)))} />
      <Ticks />
      <Nudges year={year} onChange={onChange} />
    </>
  );
}
