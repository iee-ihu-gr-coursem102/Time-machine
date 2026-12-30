export default function ChoiceGroup({ name, legend, options, value, onChange }) {
  return (
    <fieldset className="choice-group">
      <legend className="field">{legend}</legend>
      {options.map((option) => (
        <label key={option.value} className={option.value === value ? 'choice selected' : 'choice'}>
          <input type="radio" name={name} value={option.value} checked={option.value === value} onChange={() => onChange(option.value)} />
          {option.label}
          {option.hint && <small className="muted"> ({option.hint})</small>}
        </label>
      ))}
    </fieldset>
  );
}
