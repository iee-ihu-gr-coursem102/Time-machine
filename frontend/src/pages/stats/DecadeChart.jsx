import { text } from '../../i18n/el';
import { barPercent, decadeLabel, formatNumber } from '../../utils/format';

function highestValue(decades) {
  let max = 0;
  for (const decade of decades) {
    max = Math.max(max, decade.avgDiff, decade.allPlayersAvgDiff ?? 0);
  }
  return max;
}

function DecadeBars({ decade, max }) {
  const everyone = decade.allPlayersAvgDiff ?? 0;
  return (
    <div className="chart-col">
      <div className="chart-bars">
        <div className="bar mine" style={{ height: `${barPercent(decade.avgDiff, max)}%` }}>
          <span>{formatNumber(decade.avgDiff)}</span>
        </div>
        <div className="bar everyone" style={{ height: `${barPercent(everyone, max)}%` }} title={text.stats.everyone} />
      </div>
      <span className="chart-label">{decadeLabel(decade.decade)}</span>
    </div>
  );
}

export default function DecadeChart({ decades }) {
  const max = highestValue(decades);
  return (
    <div className="card">
      <div className="chart-head">
        <div><h2>{text.stats.chartTitle}</h2><p className="sub">{text.stats.chartHint}</p></div>
        <p className="legend"><span className="key mine" /> {text.stats.you} <span className="key everyone" /> {text.stats.everyone}</p>
      </div>
      <div className="chart">
        {decades.map((decade) => <DecadeBars key={decade.decade} decade={decade} max={max} />)}
      </div>
    </div>
  );
}
