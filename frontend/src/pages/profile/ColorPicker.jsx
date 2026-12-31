import { text } from '../../i18n/el';
import { PLAYER_COLORS } from '../../utils/colors';

export default function ColorPicker({ value, onChange }) {
  return (
    <fieldset>
      <legend>{text.profile.color}</legend>
      <div className="color-picker">
        {PLAYER_COLORS.map((color) => (
          <button key={color} type="button" className={color === value ? 'swatch selected' : 'swatch'}
            style={{ '--c': color }} aria-label={color} aria-pressed={color === value} onClick={() => onChange(color)} />
        ))}
      </div>
    </fieldset>
  );
}
