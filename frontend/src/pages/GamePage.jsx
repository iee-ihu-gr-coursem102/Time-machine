import { useNavigate, useParams } from 'react-router-dom';
import { useGameState } from '../hooks/useGameState';
import { text } from '../i18n/el';
import Loading from '../components/Loading';
import ErrorMessage from '../components/ErrorMessage';
import LobbyView from '../game/LobbyView';
import RoundView from '../game/RoundView';
import RevealView from '../game/RevealView';
import FinalView from '../game/FinalView';

function PhaseView({ game, actions, onLeave }) {
  if (game.status === 'waiting') {
    return <LobbyView game={game} onStart={actions.start} onLeave={onLeave} />;
  }
  if (game.status === 'round_active') {
    // key remounts RoundView each round so the year slider resets to START_YEAR
    return <RoundView key={game.currentRound} game={game} onGuess={actions.guess} />;
  }
  if (game.status === 'reveal') {
    return <RevealView game={game} onNext={actions.next} />;
  }
  if (game.status === 'finished') {
    return <FinalView game={game} />;
  }
  return <ErrorMessage error={new Error(text.errors.abandoned)} />;
}

export default function GamePage() {
  const { code } = useParams();
  const navigate = useNavigate();
  const { game, loadError, actionError, actions } = useGameState(code);
  const handleLeave = () => actions.leave().finally(() => navigate('/'));

  if (loadError || !game) {
    return loadError ? <ErrorMessage error={loadError} /> : <Loading />;
  }
  return (
    <>
      <ErrorMessage error={actionError} />
      <PhaseView game={game} actions={actions} onLeave={handleLeave} />
    </>
  );
}
