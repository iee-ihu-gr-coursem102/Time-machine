import { api } from '../../api/api';
import { useApi } from '../../hooks/useApi';
import { useEuropeanaSearch } from '../../hooks/useEuropeanaSearch';
import { text } from '../../i18n/el';
import ErrorMessage from '../../components/ErrorMessage';
import SearchFilters from './SearchFilters';
import SearchResults from './SearchResults';

export default function EuropeanaSearch({ photos }) {
  const { data } = useApi(api.categories);
  const search = useEuropeanaSearch();
  return (
    <div className="card stack">
      <div>
        <h2>{text.search.title}</h2>
        <p className="muted">{text.search.hint}</p>
      </div>
      <SearchFilters categories={data ? data.categories : []} searching={search.searching} onSearch={search.search} />
      <ErrorMessage error={search.error} />
      <SearchResults search={search} photos={photos} />
    </div>
  );
}
