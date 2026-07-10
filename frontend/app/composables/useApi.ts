/**
 * Pre-configured `$fetch` instance for the Laravel API:
 *  - prefixes the configured base URL,
 *  - attaches the bearer token from the auth store,
 *  - forces a JSON `Accept` header,
 *  - transparently signs the user out on a 401.
 */
export function useApi() {
  const config = useRuntimeConfig()
  const auth = useAuthStore()

  return $fetch.create({
    baseURL: config.public.apiBase,

    onRequest({ options }) {
      options.headers.set('Accept', 'application/json')
      if (auth.token) {
        options.headers.set('Authorization', `Bearer ${auth.token}`)
      }
    },

    onResponseError({ response }) {
      if (response.status === 401) {
        auth.clearSession()
        if (useRoute().path !== '/login') {
          navigateTo('/login')
        }
      }
    },
  })
}
