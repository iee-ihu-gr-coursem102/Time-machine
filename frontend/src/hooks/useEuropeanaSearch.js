import { useState } from 'react';
import { api } from '../api/api';

const EMPTY = { items: [], total: 0, nextCursor: null };

function addPage(old, page) {
  return { items: [...old.items, ...page.items], total: page.total, nextCursor: page.nextCursor };
}

function usePages() {
  const [results, setResults] = useState(EMPTY);
  const [searching, setSearching] = useState(false);
  const [error, setError] = useState(null);
  const load = (filters, cursor) => {
    setSearching(true);
    setError(null);
    api.searchEuropeana(filters, cursor)
      .then((page) => setResults((old) => addPage(cursor === '' ? EMPTY : old, page)))
      .catch(setError)
      .finally(() => setSearching(false));
  };
  return { ...results, searching, error, load };
}

export function useEuropeanaSearch() {
  const [filters, setFilters] = useState(null);
  const pages = usePages();
  const search = (newFilters) => {
    setFilters(newFilters);
    pages.load(newFilters, '');
  };
  return { ...pages, hasSearched: filters !== null, search, more: () => pages.load(filters, pages.nextCursor) };
}
