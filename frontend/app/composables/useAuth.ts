import { defineStore } from 'pinia'
import { toast } from 'vue-sonner'
import type { LoginPayload, LoginResponse, User } from '~/types/api'

export const useAuthStore = defineStore('auth', () => {
  const token = useCookie<string | null>('auth_token', {
    sameSite: 'lax',
    secure: false
  })
  const user = ref<User | null>(null)
  const loading = ref(false)
  const initialized = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))

  function extractToken(response: LoginResponse) {
    return response.token || response.access_token || response.data?.token || response.data?.access_token || null
  }

  function extractUser(response: LoginResponse) {
    return response.user || response.data?.user || null
  }

  function normalizeUser(response: User | { user?: User }) {
    return 'user' in response && response.user ? response.user : response as User
  }

  async function login(payload: LoginPayload) {
    loading.value = true

    try {
      const response = await useApi<LoginResponse>('/auth/login', {
        method: 'POST',
        body: payload
      })

      const nextToken = extractToken(response)

      if (!nextToken) {
        throw new Error('Login succeeded but no token was returned by the API.')
      }

      token.value = nextToken
      user.value = extractUser(response)

      if (!user.value) {
        await fetchMe()
      }

      toast.success('Signed in successfully')

      return response
    } finally {
      loading.value = false
    }
  }

  async function fetchMe() {
    const response = await useApi<User | { user?: User }>('/auth/me')
    user.value = normalizeUser(response)
    initialized.value = true
    return user.value
  }

  async function initialize() {
    if (!token.value || user.value || initialized.value) {
      initialized.value = true
      return user.value
    }

    try {
      return await fetchMe()
    } catch (error) {
      token.value = null
      user.value = null
      initialized.value = true
      throw error
    }
  }

  async function logout() {
    try {
      await useApi('/auth/logout', { method: 'POST' })
    } catch {
      // Local logout should always complete even if the token was already revoked.
    } finally {
      token.value = null
      user.value = null
      initialized.value = false
      toast.success('Signed out')
    }
  }

  return {
    token,
    user,
    loading,
    initialized,
    isAuthenticated,
    login,
    fetchMe,
    initialize,
    logout
  }
})
