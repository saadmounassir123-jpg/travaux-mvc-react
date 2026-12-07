/**
 * Client HTTP centralisé pour communiquer avec l'API PHP (/api/...).
 * Utilise les cookies de session PHP via credentials: 'include'.
 */

const API_BASE = '/api'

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

  const config = {
    method,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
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
    throw new ApiError('Impossible de joindre le serveur API. Vérifiez qu\'Apache et MySQL sont démarrés.', 0)
  }

  let payload = null
  const contentType = response.headers.get('content-type') || ''
  if (contentType.includes('application/json')) {
    payload = await response.json()
  }

  if (!response.ok || (payload && payload.success === false)) {
    const message = payload?.message || `Erreur serveur (${response.status}).`
    throw new ApiError(message, response.status, payload?.errors || {})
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
