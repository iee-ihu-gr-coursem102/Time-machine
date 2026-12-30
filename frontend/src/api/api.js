import { BASE, request } from './http';

export const api = {
  me: () => request('GET', '/api/auth/me'),
  login: (email, password) => request('POST', '/api/auth/login', { email, password }),
  register: (form) => request('POST', '/api/auth/register', form),
  logout: () => request('POST', '/api/auth/logout'),
  updateProfile: (form) => request('PUT', '/api/me/profile', form),
  changePassword: (form) => request('PUT', '/api/me/password', form),

  myGames: () => request('GET', '/api/me/games'),
  myStats: () => request('GET', '/api/me/stats'),

  adminUsers: (search) => request('GET', `/api/admin/users?search=${encodeURIComponent(search)}`),
  setUserRole: (userId, role) => request('PUT', `/api/admin/users/${userId}/role`, { role }),
  setUserBanned: (userId, banned) => request('PUT', `/api/admin/users/${userId}/ban`, { banned }),

  categories: () => request('GET', '/api/categories'),

  createGame: (settings) => request('POST', '/api/games', settings),
  joinGame: (code) => request('POST', `/api/games/${code}/join`),
  gameState: (code) => request('GET', `/api/games/${code}/state`),
  startGame: (code) => request('POST', `/api/games/${code}/start`),
  nextRound: (code) => request('POST', `/api/games/${code}/next`),
  sendGuess: (code, year) => request('POST', `/api/games/${code}/guesses`, { year }),
  leaveGame: (code) => request('POST', `/api/games/${code}/leave`),

  favorites: () => request('GET', '/api/me/favorites'),
  addFavorite: (photoId) => request('PUT', `/api/photos/${photoId}/favorite`),
  removeFavorite: (photoId) => request('DELETE', `/api/photos/${photoId}/favorite`),
  reportPhoto: (photoId, form) => request('POST', `/api/photos/${photoId}/reports`, form),

  myPacks: () => request('GET', '/api/packs/mine'),
  getPack: (packId) => request('GET', `/api/packs/${packId}`),
  createPack: (form) => request('POST', '/api/packs', form),
  updatePack: (packId, form) => request('PUT', `/api/packs/${packId}`, form),
  deletePack: (packId) => request('DELETE', `/api/packs/${packId}`),
  packPhotos: (packId) => request('GET', `/api/packs/${packId}/photos`),
  addPackPhoto: (packId, europeanaId) => request('POST', `/api/packs/${packId}/photos`, { europeana_id: europeanaId }),
  removePackPhoto: (packId, photoId) => request('DELETE', `/api/packs/${packId}/photos/${photoId}`),
  movePackPhoto: (packId, photoId, direction) => request('POST', `/api/packs/${packId}/photos/${photoId}/move`, { direction }),
  searchEuropeana: (filters, cursor) => request('GET', `/api/europeana/search?${new URLSearchParams({ ...filters, cursor })}`),
};

// Proxied via backend so the browser never calls Europeana directly
export const thumbnailUrl = (imageUrl) => `${BASE}/api/europeana/thumbnail?uri=${encodeURIComponent(imageUrl)}`;
