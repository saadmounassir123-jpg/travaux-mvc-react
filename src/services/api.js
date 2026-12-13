/**
 * Client HTTP centralisé pour communiquer avec l'API Gateway Laravel (/api/...).
 * Utilise l'authentification par jeton Bearer (émis par auth-service).
 */

const API_BASE = '/api'
const TOKEN_KEY = 'locaouvriers_token'

export function getAuthToken() {
  if (typeof localStorage === 'undefined') return null
  return localStorage.getItem(TOKEN_KEY)
}

export function setAuthToken(token) {
  if (typeof localStorage === 'undefined') return
  if (token) {
    localStorage.setItem(TOKEN_KEY, token)
  } else {
    localStorage.removeItem(TOKEN_KEY)
  }
}

export function clearAuthToken() {
  if (typeof localStorage === 'undefined') return
  localStorage.removeItem(TOKEN_KEY)
}

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

export async function apiRequest(endpoint, options = {}) {
  const { method = 'GET', body, isFormData = false, headers = {} } = options

  const token = getAuthToken()
  const config = {
    method,
    headers: {
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...headers,
    },
  }

  if (body !== undefined) {
    if (isFormData) {
      config.body = body
    } else {
      config.headers['Content-Type'] = 'application/json'
      config.body = JSON.stringify(body)
    }
  }

  let response
  try {
    response = await fetch(`${API_BASE}${endpoint}`, config)
  } catch {
    throw new ApiError('Impossible de joindre le serveur API. Vérifiez que la passerelle API et les microservices sont démarrés.', 0)
  }

  let payload = null
  const contentType = response.headers.get('content-type') || ''
  if (contentType.includes('application/json')) {
    payload = await response.json()
  }

  if (response.status === 401) {
    clearAuthToken()
  }

  if (!response.ok || (payload && payload.success === false)) {
    const message = payload?.message || `Erreur serveur (${response.status}).`
    throw new ApiError(message, response.status, payload?.errors || {})
  }

  if (payload?.data?.token) {
    setAuthToken(payload.data.token)
  } else if (endpoint === '/auth/logout') {
    clearAuthToken()
  }

  return payload
}

export const api = {
  get: (endpoint) => apiRequest(endpoint, { method: 'GET' }),
  post: (endpoint, body) => apiRequest(endpoint, { method: 'POST', body }),
  put: (endpoint, body) => apiRequest(endpoint, { method: 'PUT', body }),
  del: (endpoint) => apiRequest(endpoint, { method: 'DELETE' }),
  postForm: (endpoint, formData) => apiRequest(endpoint, { method: 'POST', body: formData, isFormData: true }),
}
