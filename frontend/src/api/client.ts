/**
 * Le SEUL fichier qui parle au réseau.
 *
 * En dev, Vite redirige /api vers http://127.0.0.1:8000 (voir vite.config.ts),
 * donc on peut utiliser une URL relative : aucun souci de CORS.
 */

const API_BASE_URL = '/api'

const TOKEN_KEY = 'boutique_token'

// ----------------------------------------------------------- Token d'auth

export function getToken(): string | null {
  return localStorage.getItem(TOKEN_KEY)
}

export function setToken(token: string): void {
  localStorage.setItem(TOKEN_KEY, token)
}

export function clearToken(): void {
  localStorage.removeItem(TOKEN_KEY)
}

// ------------------------------------------------------------- Erreur typée

/**
 * Erreur enrichie : on garde le status HTTP et les erreurs de validation
 * de Laravel pour pouvoir les afficher sous le bon champ d'un formulaire.
 */
export class ApiError extends Error {
  status: number
  errors: Record<string, string[]>

  constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

// --------------------------------------------------------------- Requête

type QueryParams = Record<string, string | number | boolean | null | undefined>

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE'
  body?: unknown
  params?: QueryParams
  /** true = ajoute le header Authorization: Bearer <token> */
  auth?: boolean
  signal?: AbortSignal
}

/** Construit /api/products?search=iphone&page=2 en ignorant les valeurs vides */
function buildUrl(path: string, params?: QueryParams): string {
  const url = `${API_BASE_URL}${path}`
  if (!params) return url

  const search = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === '') continue
    search.append(key, String(value))
  }

  const queryString = search.toString()
  return queryString ? `${url}?${queryString}` : url
}

export async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { method = 'GET', body, params, auth = false, signal } = options

  const headers: Record<string, string> = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (auth) {
    const token = getToken()
    if (token) headers.Authorization = `Bearer ${token}`
  }

  const response = await fetch(buildUrl(path, params), {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
    signal,
  })

  // 204 No Content (suppressions) : il n'y a pas de JSON à lire
  if (response.status === 204) return undefined as T

  // ⚠️ fetch ne rejette PAS sur un 404 ou un 500 : il faut tester nous-mêmes
  const payload = await response.json().catch(() => null)

  if (!response.ok) {
    const message =
      payload && typeof payload === 'object' && 'message' in payload
        ? String(payload.message)
        : `Erreur HTTP ${response.status}`

    const errors =
      payload && typeof payload === 'object' && 'errors' in payload
        ? (payload.errors as Record<string, string[]>)
        : {}

    // Token expiré ou invalide : on nettoie pour forcer une reconnexion
    if (response.status === 401) clearToken()

    throw new ApiError(message, response.status, errors)
  }

  return payload as T
}
