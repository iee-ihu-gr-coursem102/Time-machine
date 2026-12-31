import { text } from '../../i18n/el';
import { formatNumber } from '../../utils/format';

function Tile({ label, value }) {
  return (
    <div className="card tile">
      <span className="sub">{label}</span>
      <strong>{value}</strong>
    </div>
  );
}

export default function SummaryTiles({ totals, records }) {
  const record10 = records.find((record) => record.totalRounds === 10);
  return (
    <div className="tiles">
      <Tile label={text.stats.avgPoints} value={formatNumber(totals.avgPoints)} />
      <Tile label={text.stats.avgDiff} value={`${formatNumber(totals.avgDiff)} ${text.stats.years}`} />
      <Tile label={text.stats.exactHits} value={formatNumber(totals.exactHits)} />
      <Tile label={`${text.profile.records} (10 ${text.profile.roundsWord})`} value={record10 ? formatNumber(record10.bestScore) : '—'} />
    </div>
  );
}
