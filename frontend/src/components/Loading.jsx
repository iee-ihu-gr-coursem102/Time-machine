import { text } from '../i18n/el';

export default function Loading({ message }) {
  return (
    <div className="loading">
      <div className="spinner" aria-hidden="true" />
      <p>{message || text.loading}</p>
    </div>
  );
}
