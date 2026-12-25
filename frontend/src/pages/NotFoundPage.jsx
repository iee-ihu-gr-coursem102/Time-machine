import { Link } from 'react-router-dom';
import { text } from '../i18n/el';

export default function NotFoundPage() {
  return (
    <div className="card form-card">
      <h1>404</h1>
      <p>{text.errors.notFound}</p>
      <Link className="link" to="/">{text.final.home}</Link>
    </div>
  );
}
