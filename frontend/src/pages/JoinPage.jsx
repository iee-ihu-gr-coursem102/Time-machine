import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { text } from '../i18n/el';

function CodeInput({ value, onChange }) {
  return (
    <label className="field">
      {text.join.code}
      <input type="text" value={value} onChange={(e) => onChange(e.target.value.toUpperCase())}
        maxLength={6} required pattern="[A-Za-z0-9]{6}" autoFocus />
    </label>
  );
}

export default function JoinPage() {
  const [code, setCode] = useState('');
  const navigate = useNavigate();
  const handleSubmit = (event) => {
    event.preventDefault();
    navigate(`/g/${code.trim()}`);
  };
  return (
    <form className="card form-card" onSubmit={handleSubmit}>
      <h1>{text.join.title}</h1>
      <CodeInput value={code} onChange={setCode} />
      <button className="primary wide">{text.join.button}</button>
    </form>
  );
}
