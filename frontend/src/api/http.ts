export type FieldErrors = Record<string, string[]>

export class ApiError extends Error {
  readonly status: number
  readonly fieldErrors: FieldErrors

  constructor(message: string, status: number, fieldErrors: FieldErrors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fieldErrors = fieldErrors
  }
}

const API_BASE = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '')

function getCookie(name: string): string | null {
  if (typeof document === 'undefined') return null
  const prefix = `${name}=`
  const match = document.cookie
    .split('; ')
    .find((row) => row.startsWith(prefix))
  return match ? decodeURIComponent(match.slice(prefix.length)) : null
}

export function buildApiUrl(path: string, apiBase: string = API_BASE): string {
  const trimmed = path.trim()
  if (trimmed === '') return ''
  if (/^https?:\/\//i.test(trimmed) || trimmed.startsWith('blob:') || trimmed.startsWith('data:')) {
    return trimmed
  }
  const cleanBase = apiBase.replace(/\/$/, '')
  const normalized = trimmed.startsWith('/') ? trimmed : `/${trimmed}`
  return `${cleanBase}${normalized}`
}

function buildUrl(path: string): string {
  return buildApiUrl(path)
}

export async function ensureCsrfCookie(): Promise<void> {
  const response = await fetch(buildUrl('/sanctum/csrf-cookie'), {
    method: 'GET',
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
  })

  if (!response.ok) {
    throw new ApiError('Unable to initialize security session.', response.status)
  }
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  isFormData?: boolean
  requiresCsrf?: boolean
  signal?: AbortSignal
}

export async function apiRequest<T>(
  path: string,
  options: RequestOptions = {},
): Promise<T> {
  const {
    method = 'GET',
    body,
    isFormData = false,
    requiresCsrf = method !== 'GET',
    signal,
  } = options

  if (requiresCsrf && !getCookie('XSRF-TOKEN')) {
    await ensureCsrfCookie()
  }

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  }

  const xsrf = getCookie('XSRF-TOKEN')
  if (xsrf) {
    headers['X-XSRF-TOKEN'] = xsrf
  }

  let payload: BodyInit | undefined
  if (body !== undefined) {
    if (isFormData && body instanceof FormData) {
      payload = body
    } else {
      headers['Content-Type'] = 'application/json'
      payload = JSON.stringify(body)
    }
  }

  const response = await fetch(buildUrl(path), {
    method,
    credentials: 'include',
    headers,
    body: payload,
    signal,
  })

  const contentType = response.headers.get('content-type') || ''
  const isJson = contentType.includes('application/json')
  const parsed = isJson ? await response.json().catch(() => null) : null

  if (!response.ok) {
    const message =
      (parsed && typeof parsed.message === 'string' && parsed.message) ||
      `Request failed (${response.status}).`
    const fieldErrors: FieldErrors =
      parsed && typeof parsed.errors === 'object' && parsed.errors !== null
        ? parsed.errors
        : {}

    throw new ApiError(message, response.status, fieldErrors)
  }

  return parsed as T
}
