import { describe, it, expect, beforeEach, vi } from 'vitest'
import { api, getAuthToken, setAuthToken, clearAuthToken, ApiError } from './api'

describe('api client Bearer token', () => {
  const store = {}

  beforeEach(() => {
    Object.keys(store).forEach((k) => delete store[k])
    globalThis.localStorage = {
      getItem: (k) => (k in store ? store[k] : null),
      setItem: (k, v) => { store[k] = String(v) },
      removeItem: (k) => { delete store[k] },
    }
    vi.restoreAllMocks()
  })

  it('stocke le jeton lors du login et envoie Authorization Bearer', async () => {
    globalThis.fetch = vi.fn()
      .mockResolvedValueOnce(new Response(JSON.stringify({
        success: true,
        data: { user: { id: 2, role: 'client' }, token: 'tok-123' },
      }), { status: 200, headers: { 'content-type': 'application/json' } }))
      .mockResolvedValueOnce(new Response(JSON.stringify({
        success: true,
        data: { reservations: [] },
      }), { status: 200, headers: { 'content-type': 'application/json' } }))

    await api.post('/auth/login', { email: 'client@test.com', password: 'secret' })
    expect(getAuthToken()).toBe('tok-123')

    await api.get('/reservations')
    const [, secondCallOptions] = globalThis.fetch.mock.calls[1]
    expect(secondCallOptions.headers.Authorization).toBe('Bearer tok-123')
  })

  it('supprime le jeton sur reponse 401 et sur logout', async () => {
    setAuthToken('tok-expired')
    globalThis.fetch = vi.fn().mockResolvedValueOnce(
      new Response(JSON.stringify({ success: false, message: 'Non autorisé' }), {
        status: 401,
        headers: { 'content-type': 'application/json' },
      })
    )

    await expect(api.get('/auth/me')).rejects.toBeInstanceOf(ApiError)
    expect(getAuthToken()).toBeNull()

    setAuthToken('tok-valid')
    clearAuthToken()
    expect(getAuthToken()).toBeNull()
  })
})
