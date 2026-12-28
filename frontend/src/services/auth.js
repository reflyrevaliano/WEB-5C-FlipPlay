import {
  API_BASE_URL,
  apiFetch,
  clearSession,
  getStoredUser,
  getToken,
  getUserRole,
  saveSession,
} from './api.js';

export function isAuthenticated() {
  return Boolean(getToken());
}

export function isCreator() {
  return isAuthenticated() && getUserRole() === 'creator';
}

export { getStoredUser, getUserRole, clearSession };

export async function loginRequest(email, password, expectedRole = null) {
  // Menggunakan fetch langsung saat login karena token JWT belum tersedia
  const payload = expectedRole
    ? { email, password, expected_role: expectedRole }
    : { email, password };

  const response = await fetch(`${API_BASE_URL}/auth/login`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(payload),
  });

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    const err = new Error(data?.message || 'Email atau password tidak sesuai.');
    err.status = response.status;
    err.errors = data?.errors || null;
    throw err;
  }

  saveSession(data.token, data.user);
  return data;
}

export async function registerRequest({ name, email, password, password_confirmation }) {
  const response = await fetch(`${API_BASE_URL}/auth/register`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ name, email, password, password_confirmation }),
  });

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    const err = new Error(data?.message || 'Registrasi gagal. Periksa kembali input Anda.');
    err.status = response.status;
    err.errors = data?.errors || null;
    throw err;
  }

  return data;
}

export async function syncCurrentUser() {
  if (!isAuthenticated()) return null;
  const data = await apiFetch('/auth/me');
  if (data?.user) {
    saveSession(null, data.user);
    return data.user;
  }
  return null;
}

export async function logoutRequest() {
  try {
    if (isAuthenticated()) {
      await apiFetch('/auth/logout', { method: 'POST', skipAuthRedirect: true });
    }
  } finally {
    // Tetap hapus token lokal meskipun token di server sudah kedaluwarsa
    clearSession();
  }
}
