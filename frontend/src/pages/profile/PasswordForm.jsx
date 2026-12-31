import { api } from '../../api/api';
import { useForm } from '../../hooks/useForm';
import { text } from '../../i18n/el';
import TextField from '../../components/TextField';

const EMPTY_FORM = { current_password: '', password: '', password_confirmation: '' };

export default function PasswordForm({ onDone }) {
  const form = useForm(EMPTY_FORM, (values) => api.changePassword(values).then(() => onDone(true)));
  const props = (name) => ({ name, type: 'password', value: form.values[name], onChange: (v) => form.setField(name, v), errors: form.fieldErrors });
  return (
    <form className="stack" onSubmit={form.submit}>
      <TextField label={text.profile.currentPassword} {...props('current_password')} />
      <TextField label={text.profile.newPassword} {...props('password')} />
      <TextField label={text.profile.newPasswordConfirm} {...props('password_confirmation')} />
      <div className="row-actions">
        <button type="button" className="ghost" onClick={() => onDone(false)}>{text.profile.cancel}</button>
        <button className="primary" disabled={form.sending}>{text.profile.changePassword}</button>
      </div>
    </form>
  );
}
