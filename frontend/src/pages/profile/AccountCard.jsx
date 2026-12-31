import { useState } from 'react';
import { useAuth } from '../../auth/useAuth';
import { useForm } from '../../hooks/useForm';
import { text } from '../../i18n/el';
import TextField from '../../components/TextField';
import ColorPicker from './ColorPicker';
import PasswordForm from './PasswordForm';

function DetailsForm({ user, onPasswordClick, message, setMessage }) {
  const { updateProfile } = useAuth();
  const form = useForm({ name: user.name, color: user.color }, (values) => updateProfile(values).then(() => setMessage(text.profile.saved)));
  return (
    <form className="stack" onSubmit={form.submit}>
      <TextField label={text.profile.name} name="name" value={form.values.name} onChange={(v) => form.setField('name', v)} errors={form.fieldErrors} />
      <ColorPicker value={form.values.color} onChange={(color) => form.setField('color', color)} />
      {message && <p className="success" role="status">{message}</p>}
      <div className="row-actions">
        <button type="button" className="ghost" onClick={onPasswordClick}>{text.profile.changePassword}</button>
        <button className="primary" disabled={form.sending}>{text.profile.save}</button>
      </div>
    </form>
  );
}

export default function AccountCard({ user }) {
  const [changingPassword, setChangingPassword] = useState(false);
  const [message, setMessage] = useState('');
  const handlePasswordDone = (changed) => {
    setChangingPassword(false);
    setMessage(changed ? text.profile.passwordChanged : '');
  };
  const details = <DetailsForm user={user} onPasswordClick={() => setChangingPassword(true)} message={message} setMessage={setMessage} />;
  return (
    <div className="card">
      <h2>{text.profile.account}</h2>
      {changingPassword ? <PasswordForm onDone={handlePasswordDone} /> : details}
    </div>
  );
}
