export default function TextField({ label, name, type = 'text', value, onChange, errors = {} }) {
  const fieldErrors = errors[name] || [];
  return (
    <label className="field">
      {label}
      <input type={type} name={name} value={value} onChange={(event) => onChange(event.target.value)} required />
      {fieldErrors.map((message) => <span key={message} className="field-error">{message}</span>)}
    </label>
  );
}
