import type { LoginResponse, User } from '~/types'

export const useAuthStore = defineStore('auth', () => {
  // Token lives in a cookie so it survives reloads and is readable by middleware.
  const token = useCookie<string | null>('auth_token', {
    maxAge: 60 * 60 * 24 * 30,
    sameSite: 'lax',
  })

  const user = ref<User | null>(null)

  const isAuthenticated = computed(() => Boolean(token.value))
  const isAdmin = computed(() => user.value?.is_admin ?? false)

  async function login(email: string, password: string): Promise<void> {
    const api = useApi()
    const res = await api<LoginResponse>('/auth/login', {
      method: 'POST',
      body: { email, password },
    })
    token.value = res.token
    user.value = res.user
  }

  async function fetchUser(): Promise<void> {
    const api = useApi()
    const res = await api<{ data: User }>('/user')
    user.value = res.data
  }

  /** Clear the local session (token cookie + user) without a server round-trip. */
  function clearSession(): void {
    token.value = null
    user.value = null
  }

  async function logout(): Promise<void> {
    const api = useApi()
    try {
      await api('/auth/logout', { method: 'POST' })
    }
    finally {
      clearSession()
      await navigateTo('/login')
    }
  }

  return { token, user, isAuthenticated, isAdmin, login, fetchUser, logout, clearSession }
})
