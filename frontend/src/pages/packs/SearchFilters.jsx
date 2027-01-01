import { useState } from 'react';
import { text } from '../../i18n/el';

const EMPTY_FILTERS = { category: '', country: '', decade: '', text: '' };
const DECADES = Array.from({ length: 15 }, (_, index) => 1850 + index * 10);

function FilterSelect({ label, value, options, onChange }) {
  return (
    <label className="field">
      {label}
      <select value={value} onChange={(event) => onChange(event.target.value)}>
        <option value="">{text.search.any}</option>
        {options.map(([optionValue, optionLabel]) => <option key={optionValue} value={optionValue}>{optionLabel}</option>)}
      </select>
    </label>
  );
}

function FilterSelects({ filters, setField, categories }) {
  return (
    <>
      <FilterSelect label={text.search.category} value={filters.category} onChange={(v) => setField('category', v)}
        options={categories.map((category) => [category.slug, category.name])} />
      <FilterSelect label={text.search.country} value={filters.country} onChange={(v) => setField('country', v)}
        options={Object.entries(text.search.countries)} />
      <FilterSelect label={text.search.decade} value={filters.decade} onChange={(v) => setField('decade', v)}
        options={DECADES.map((decade) => [String(decade), `${decade}s`])} />
    </>
  );
}

function TextFilter({ value, onChange }) {
  return (
    <label className="field">
      {text.search.text}
      <input type="text" maxLength={100} value={value} placeholder={text.search.textPlaceholder} onChange={(event) => onChange(event.target.value)} />
    </label>
  );
}

export default function SearchFilters({ categories, searching, onSearch }) {
  const [filters, setFilters] = useState(EMPTY_FILTERS);
  const setField = (name, value) => setFilters((old) => ({ ...old, [name]: value }));
  const submit = (event) => {
    event.preventDefault();
    onSearch(filters);
  };
  return (
    <form className="search-filters" onSubmit={submit}>
      <FilterSelects filters={filters} setField={setField} categories={categories} />
      <TextFilter value={filters.text} onChange={(v) => setField('text', v)} />
      <button className="primary" disabled={searching}>{searching ? text.search.searching : text.search.button}</button>
    </form>
  );
}
