import { Link, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth/useAuth';
import { useForm } from '../hooks/useForm';
import { text } from '../i18n/el';
import TextField from '../components/TextField';
import ErrorMessage from '../components/ErrorMessage';

function LoginFields({ form }) {
  const props = (name) => ({ name, value: form.values[name], onChange: (v) => form.setField(name, v) });
  return (
    <>
      <TextField label={text.auth.email} type="email" {...props('email')} />
      <TextField label={text.auth.password} type="password" {...props('password')} />
    </>
  );
}

export default function LoginPage() {
  const { login } = useAuth();
  const navigate = useNavigate();
  const goTo = useLocation().state?.from || '/play/new';
  const form = useForm({ email: '', password: '' }, (v) => login(v.email, v.password).then(() => navigate(goTo)));

  return (
    <form className="card form-card" onSubmit={form.submit}>
      <h1>{text.auth.loginTitle}</h1>
      <ErrorMessage error={form.error} />
      <LoginFields form={form} />
      <button className="primary wide" disabled={form.sending}>{text.auth.loginButton}</button>
      <p className="form-footer">{text.auth.noAccount} <Link to="/register" state={{ from: goTo }}>{text.nav.register}</Link></p>
    </form>
  );
}
