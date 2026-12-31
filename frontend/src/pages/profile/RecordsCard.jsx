import { text } from '../../i18n/el';
import { formatDate, formatNumber } from '../../utils/format';

const ROUND_OPTIONS = [10, 20];

function RecordBox({ rounds, record }) {
  return (
    <div className="record-box">
      <span className="sub">{rounds} {text.profile.roundsWord}</span>
      {record
        ? <><strong>{formatNumber(record.bestScore)}</strong><span className="sub">{text.profile.onDate} {formatDate(record.date)}</span></>
        : <span className="sub">{text.profile.noRecord}</span>}
    </div>
  );
}

function RecordBoxes({ records }) {
  return (
    <div className="record-boxes">
      {ROUND_OPTIONS.map((rounds) => (
        <RecordBox key={rounds} rounds={rounds} record={records.find((record) => record.totalRounds === rounds)} />
      ))}
    </div>
  );
}

export default function RecordsCard({ stats }) {
  return (
    <div className="card">
      <h2>{text.profile.records}</h2>
      <p className="sub">{text.profile.recordsHint}</p>
      <RecordBoxes records={stats.records} />
      <dl className="facts">
        <dt>{text.profile.games}</dt><dd>{formatNumber(stats.totals.games)}</dd>
        <dt>{text.profile.avgPoints}</dt><dd>{formatNumber(stats.totals.avgPoints)}</dd>
      </dl>
    </div>
  );
}
