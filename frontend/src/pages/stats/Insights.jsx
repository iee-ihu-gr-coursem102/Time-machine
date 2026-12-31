import { text } from '../../i18n/el';
import { decadeLabel, formatNumber, signed } from '../../utils/format';

function InsightCard({ big, title, body }) {
  return (
    <div className="card insight">
      <strong>{big}</strong>
      <h3>{title}</h3>
      <p className="sub">{body}</p>
    </div>
  );
}

function biasText(bias) {
  if (bias > 0) {
    return text.stats.later;
  }
  return bias < 0 ? text.stats.earlier : text.stats.noBias;
}

export default function Insights({ stats }) {
  if (!stats.worst) {
    return <p className="muted">{text.stats.notEnough}</p>;
  }
  const { worst, best, biggestBias } = stats;
  return (
    <div className="insights">
      <InsightCard big={decadeLabel(worst.decade)} title={text.stats.worst} body={`${text.stats.worstText} (${formatNumber(worst.avgDiff)} ${text.stats.years})`} />
      <InsightCard big={decadeLabel(best.decade)} title={text.stats.best} body={`${text.stats.bestText} (${formatNumber(best.avgDiff)} ${text.stats.years})`} />
      <InsightCard big={signed(biggestBias.bias)} title={`${text.stats.bias}: ${decadeLabel(biggestBias.decade)}`} body={biasText(biggestBias.bias)} />
    </div>
  );
}
