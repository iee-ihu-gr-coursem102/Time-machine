import { text } from '../../i18n/el';

const MIN_PHOTOS = 5;

export default function CategorySelect({ categories, value, onChange }) {
  const playable = categories.filter((category) => category.photoCount >= MIN_PHOTOS);
  return (
    <label className="field">
      {text.newGame.chooseCategory}
      <select value={value} onChange={(event) => onChange(event.target.value)} required>
        <option value="" disabled hidden>{text.newGame.chooseCategoryPlaceholder}</option>
        {playable.map((category) => (
          <option key={category.id} value={category.id}>{category.name} ({category.photoCount} {text.newGame.photos})</option>
        ))}
      </select>
    </label>
  );
}
