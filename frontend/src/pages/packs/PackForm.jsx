import { useState } from 'react';
import { useForm } from '../../hooks/useForm';
import { text } from '../../i18n/el';
import TextField from '../../components/TextField';
import ErrorMessage from '../../components/ErrorMessage';

function MoreFields({ form }) {
  return (
    <>
      <label className="field">
        {text.packs.description}
        <textarea maxLength={500} value={form.values.description} onChange={(event) => form.setField('description', event.target.value)} />
      </label>
      <label className="checkbox">
        <input type="checkbox" checked={form.values.is_public} onChange={(event) => form.setField('is_public', event.target.checked)} />
        {text.packs.isPublic}
      </label>
    </>
  );
}

function FormActions({ saved, sending, submitLabel }) {
  return (
    <div className="row-actions">
      {saved ? <p className="success">{text.packs.saved}</p> : <span />}
      <button className="primary" disabled={sending}>{submitLabel}</button>
    </div>
  );
}

function useSavedForm(initial, onSubmit) {
  const [saved, setSaved] = useState(false);
  const save = (values) => {
    setSaved(false);
    return onSubmit(values).then(() => setSaved(true));
  };
  return { form: useForm(initial, save), saved };
}

export default function PackForm({ initial, submitLabel, onSubmit }) {
  const { form, saved } = useSavedForm(initial, onSubmit);
  return (
    <form className="stack" onSubmit={form.submit}>
      <ErrorMessage error={form.error} />
      <TextField label={text.packs.name} name="title" value={form.values.title} onChange={(v) => form.setField('title', v)} errors={form.fieldErrors} />
      <MoreFields form={form} />
      <FormActions saved={saved} sending={form.sending} submitLabel={submitLabel} />
    </form>
  );
}
