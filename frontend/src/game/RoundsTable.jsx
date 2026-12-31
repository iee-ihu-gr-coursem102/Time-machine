import { BASE } from '../api/http';
import { text } from '../i18n/el';
import FavoriteButton from '../components/FavoriteButton';

function RoundRow({ code, round }) {
  return (
    <tr>
      <td>{round.number}</td>
      <td><img src={`${BASE}/api/games/${code}/rounds/${round.number}/image`} alt="" /></td>
      <td className="year-cell">{round.year}</td>
      <td>{round.myGuess ?? '—'}</td>
      <td className="pts">{round.myPoints}</td>
      <td><FavoriteButton photoId={round.photoId} initial={round.isFavorite} compact /></td>
    </tr>
  );
}

export default function RoundsTable({ code, rounds }) {
  return (
    <div className="card table-wrap">
      <h2>{text.final.yourRounds}</h2>
      <table>
        <thead>
          <tr><th>#</th><th>{text.final.photo}</th><th>{text.final.year}</th><th>{text.final.yourGuess}</th><th>{text.final.points}</th><th></th></tr>
        </thead>
        <tbody>
          {rounds.map((round) => <RoundRow key={round.number} code={code} round={round} />)}
        </tbody>
      </table>
    </div>
  );
}
