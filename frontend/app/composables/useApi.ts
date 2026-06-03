import type { FetchOptions } from 'ofetch'

export function useApi<T>(path: string, options: FetchOptions = {}) {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('auth_token')
  const headers = new Headers(options.headers as HeadersInit)

  headers.set('Accept', 'application/json')

  if (token.value) {
    headers.set('Authorization', `Bearer ${token.value}`)
  }

  return $fetch<T>(path, {
    baseURL: config.public.apiBase,
    ...options,
    headers
  })
}
