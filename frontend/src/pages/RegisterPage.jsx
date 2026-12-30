import { Link, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth/useAuth';
import { useForm } from '../hooks/useForm';
import { text } from '../i18n/el';
import TextField from '../components/TextField';

// Field names must match backend AuthController::register payload
const EMPTY_FORM = { name: '', email: '', password: '', password_confirmation: '' };

function RegisterFields({ form }) {
  const props = (name) => ({ name, value: form.values[name], onChange: (v) => form.setField(name, v), errors: form.fieldErrors });
  return (
    <>
      <TextField label={text.auth.name} {...props('name')} />
      <TextField label={text.auth.email} type="email" {...props('email')} />
      <TextField label={text.auth.password} type="password" {...props('password')} />
      <TextField label={text.auth.passwordConfirm} type="password" {...props('password_confirmation')} />
    </>
  );
}

export default function RegisterPage() {
  const { register } = useAuth();
  const navigate = useNavigate();
  const goTo = useLocation().state?.from || '/play/new';
  const form = useForm(EMPTY_FORM, (values) => register(values).then(() => navigate(goTo)));

  return (
    <form className="card form-card" onSubmit={form.submit}>
      <h1>{text.auth.registerTitle}</h1>
      <RegisterFields form={form} />
      <button className="primary wide" disabled={form.sending}>{text.auth.registerButton}</button>
      <p className="form-footer">{text.auth.haveAccount} <Link to="/login" state={{ from: goTo }}>{text.nav.login}</Link></p>
    </form>
  );
}
