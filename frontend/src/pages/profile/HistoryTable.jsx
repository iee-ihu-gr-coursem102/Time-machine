import { Link } from 'react-router-dom';
import { api } from '../../api/api';
import { useApi } from '../../hooks/useApi';
import { text } from '../../i18n/el';
import { formatDate, formatNumber } from '../../utils/format';
import Loading from '../../components/Loading';
import ErrorMessage from '../../components/ErrorMessage';

function modeText(game) {
  const rounds = game.totalRounds === 20 ? ` · 20 ${text.profile.roundsWord}` : '';
  if (game.mode === 'solo') {
    return text.history.solo + rounds;
  }
  return `${text.history.multi} (${game.players})${rounds}`;
}

function sourceText(game) {
  if (game.source === 'category' && game.categoryName) {
    return game.categoryName;
  }
  if (game.source === 'pack' && game.packTitle) {
    return `${text.history.pack}: ${game.packTitle}`;
  }
  return text.history.random;
}

function HistoryRow({ game }) {
  return (
    <tr>
      <td>{formatDate(game.date)}</td>
      <td>{modeText(game)}</td>
      <td className="muted">{sourceText(game)}</td>
      <td>{game.rank ? `${game.rank}η` : '—'}</td>
      <td className="pts">{formatNumber(game.score)}</td>
      <td><Link className="link" to={`/g/${game.code}`}>{text.history.details}</Link></td>
    </tr>
  );
}

function HistoryRows({ games }) {
  if (games.length === 0) {
    return <p className="muted">{text.history.empty}</p>;
  }
  return (
    <table>
      <thead>
        <tr><th>{text.history.date}</th><th>{text.history.mode}</th><th>{text.history.photos}</th><th>{text.history.rank}</th><th>{text.history.points}</th><th></th></tr>
      </thead>
      <tbody>{games.map((game) => <HistoryRow key={game.code} game={game} />)}</tbody>
    </table>
  );
}

export default function HistoryTable() {
  const { data, loading, error } = useApi(api.myGames);
  return (
    <div className="card table-wrap">
      <h2>{text.history.title}</h2>
      {loading && <Loading />}
      <ErrorMessage error={error} />
      {data && <HistoryRows games={data.games} />}
    </div>
  );
}
