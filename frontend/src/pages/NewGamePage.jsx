import { useNavigate } from 'react-router-dom';
import { api } from '../api/api';
import { useApi } from '../hooks/useApi';
import { useForm } from '../hooks/useForm';
import { text } from '../i18n/el';
import ErrorMessage from '../components/ErrorMessage';
import ChoiceGroup from './new-game/ChoiceGroup';
import CategorySelect from './new-game/CategorySelect';
import NumberSelect from './new-game/NumberSelect';

const DEFAULTS = { mode: 'solo', source: 'random', category_id: '', total_rounds: 10, round_seconds: 45 };

const MODES = [
  { value: 'solo', label: text.newGame.solo, hint: text.newGame.soloHint },
  { value: 'multi', label: text.newGame.multi, hint: text.newGame.multiHint },
];
const SOURCES = [
  { value: 'random', label: text.newGame.random },
  { value: 'category', label: text.newGame.category },
];
const ROUNDS = [
  { value: 10, label: text.newGame.rounds10 },
  { value: 20, label: text.newGame.rounds20 },
];

// Solo skips the lobby and starts immediately
async function createGame(values) {
  const game = await api.createGame(values);
  if (values.mode === 'solo') {
    await api.startGame(game.code);
  }
  return game.code;
}

function GameSettings({ form, categories }) {
  const v = form.values;
  return (
    <>
      <ChoiceGroup name="mode" legend={text.newGame.mode} options={MODES} value={v.mode} onChange={(value) => form.setField('mode', value)} />
      <ChoiceGroup name="source" legend={text.newGame.source} options={SOURCES} value={v.source} onChange={(value) => form.setField('source', value)} />
      {v.source === 'category' && <CategorySelect categories={categories} value={v.category_id} onChange={(value) => form.setField('category_id', value)} />}
      <ChoiceGroup name="total_rounds" legend={text.newGame.rounds} options={ROUNDS} value={v.total_rounds} onChange={(value) => form.setField('total_rounds', value)} />
      <div className="settings">
        <NumberSelect label={text.newGame.seconds} options={[30, 45, 60, 90]} unit={text.newGame.secondsUnit} value={v.round_seconds} onChange={(value) => form.setField('round_seconds', value)} />
      </div>
    </>
  );
}

function submitLabel(form) {
  if (form.sending) {
    return text.lobby.starting;
  }
  return form.values.mode === 'solo' ? text.newGame.startSolo : text.newGame.create;
}

export default function NewGamePage() {
  const navigate = useNavigate();
  const { data } = useApi(api.categories);
  const form = useForm(DEFAULTS, (values) => createGame(values).then((code) => navigate(`/g/${code}`)));

  return (
    <form className="card form-card" onSubmit={form.submit}>
      <h1>{text.newGame.title}</h1>
      <ErrorMessage error={form.error} />
      <GameSettings form={form} categories={data ? data.categories : []} />
      <button className="primary wide" disabled={form.sending}>{submitLabel(form)}</button>
    </form>
  );
}
