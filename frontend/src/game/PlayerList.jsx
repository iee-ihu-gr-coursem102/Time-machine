import { text } from '../i18n/el';
import PlayerDot from '../components/PlayerDot';

function PlayerRow({ player, showAnswered, showScore }) {
  return (
    <li>
      <PlayerDot color={player.color} />
      <span className={player.hasLeft ? 'grow left' : 'grow'}>{player.name}</span>
      {player.isHost && <span className="tag">{text.lobby.host}</span>}
      {player.isMe && <span className="tag">{text.lobby.you}</span>}
      {showAnswered && player.hasAnswered && <span className="pts">✓</span>}
      {showScore && <span className="pts">{player.score}</span>}
    </li>
  );
}

export default function PlayerList({ players, showAnswered = false, showScore = false }) {
  return (
    <ul className="player-list">
      {players.map((player) => (
        <PlayerRow key={player.id} player={player} showAnswered={showAnswered} showScore={showScore} />
      ))}
    </ul>
  );
}
