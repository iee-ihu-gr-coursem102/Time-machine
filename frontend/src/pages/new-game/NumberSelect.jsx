export default function NumberSelect({ label, options, unit = '', value, onChange }) {
  return (
    <label>
      {label}
      <select value={value} onChange={(event) => onChange(Number(event.target.value))}>
        {options.map((number) => (
          <option key={number} value={number}>{number} {unit}</option>
        ))}
      </select>
    </label>
  );
}
