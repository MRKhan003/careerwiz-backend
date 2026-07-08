// Authentication utility functions

export function getSessionToken() {
  return localStorage.getItem('session_token');
}

export function isAuthenticated() {
  return localStorage.getItem('isAuthenticated') === 'true' && getSessionToken() !== null;
}

export function getUser() {
  const userStr = localStorage.getItem('user');
  return userStr ? JSON.parse(userStr) : null;
}

export function logout() {
  localStorage.removeItem('user');
  localStorage.removeItem('session_token');
  localStorage.removeItem('isAuthenticated');
}

export function getAuthHeaders() {
  const sessionToken = getSessionToken();
  return {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    ...(sessionToken && { 'X-Session-Token': sessionToken })
  };
}
