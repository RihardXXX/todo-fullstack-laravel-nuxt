/**
 * Restore the session on boot: if we have a token cookie but no user yet,
 * load the current user. A 401 is handled by `useApi` (clears token +
 * redirects to /login), so failures here are safe to swallow.
 */
export default defineNuxtPlugin(async () => {
  const auth = useAuthStore()

  if (auth.token && !auth.user) {
    try {
      await auth.fetchUser()
    }
    catch {
      // handled by useApi's 401 interceptor
    }
  }
})
