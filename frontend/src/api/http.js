import { text } from '../i18n/el';

export const BASE = import.meta.env.BASE_URL.replace(/\/$/, '');

export class ApiError extends Error {
  constructor(status, data) {
    super(data.message || text.errors.generic);
    this.status = status;
    this.fieldErrors = data.errors || {};
  }
}

function readCookie(name) {
  const found = document.cookie.split('; ').find((part) => part.startsWith(name + '='));
  return found ? decodeURIComponent(found.split('=')[1]) : '';
}

async function ensureCsrfCookie() {
  if (readCookie('XSRF-TOKEN') === '') {
    await fetch(BASE + '/api/csrf-cookie', { credentials: 'include' });
  }
}

function buildHeaders() {
  return {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
  };
}

async function send(method, url, body) {
  try {
    const options = { method, credentials: 'include', headers: buildHeaders() };
    if (body !== undefined) {
      options.body = JSON.stringify(body);
    }
    return await fetch(BASE + url, options);
  } catch {
    throw new ApiError(0, { message: text.errors.network });
  }
}

export async function request(method, url, body) {
  if (method !== 'GET') {
    await ensureCsrfCookie();
  }
  const response = await send(method, url, body);
  // Non-JSON responses (e.g. proxy/server 502) fall back to an empty object
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new ApiError(response.status, data);
  }
  return data;
}
