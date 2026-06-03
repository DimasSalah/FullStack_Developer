export default defineNuxtRouteMiddleware(async (to) => {
  const auth = useAuthStore()

  if (!auth.token) {
    return navigateTo({
      path: '/login',
      query: { redirect: to.fullPath }
    })
  }

  try {
    await auth.initialize()
  } catch {
    return navigateTo({
      path: '/login',
      query: { redirect: to.fullPath }
    })
  }
})
