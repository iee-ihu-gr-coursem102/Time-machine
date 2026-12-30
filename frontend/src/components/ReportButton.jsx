import { useState } from 'react';
import { api } from '../api/api';
import { useForm } from '../hooks/useForm';
import { text } from '../i18n/el';
import ErrorMessage from './ErrorMessage';

const EMPTY_FORM = { reason: 'wrong_year', comment: '' };

function ReasonSelect({ value, onChange }) {
  return (
    <label className="field">
      {text.report.reason}
      <select value={value} onChange={(event) => onChange(event.target.value)}>
        {Object.entries(text.report.reasons).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
      </select>
    </label>
  );
}

function CommentField({ value, onChange }) {
  return (
    <label className="field">
      {text.report.comment}
      <textarea maxLength={300} value={value} onChange={(event) => onChange(event.target.value)} />
    </label>
  );
}

function ReportForm({ photoId, onSent, onCancel }) {
  const form = useForm(EMPTY_FORM, (values) => api.reportPhoto(photoId, values).then(onSent));
  return (
    <form className="report-form" onSubmit={form.submit}>
      <ErrorMessage error={form.error} />
      <ReasonSelect value={form.values.reason} onChange={(v) => form.setField('reason', v)} />
      <CommentField value={form.values.comment} onChange={(v) => form.setField('comment', v)} />
      <div className="row-actions">
        <button type="button" className="ghost small" onClick={onCancel}>{text.report.cancel}</button>
        <button className="primary small" disabled={form.sending}>{text.report.send}</button>
      </div>
    </form>
  );
}

export default function ReportButton({ photoId }) {
  const [state, setState] = useState('closed');
  if (state === 'sent') {
    return <p className="success">{text.report.thanks}</p>;
  }
  if (state === 'open') {
    return <ReportForm photoId={photoId} onSent={() => setState('sent')} onCancel={() => setState('closed')} />;
  }
  return <button type="button" className="ghost report-button" onClick={() => setState('open')}>{text.report.open}</button>;
}
