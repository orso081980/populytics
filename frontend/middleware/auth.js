export default defineNuxtRouteMiddleware(async (to, from) => {
  const { isAuthenticated, checkAuth } = useAuth()
  
  await checkAuth()
  
  if (!isAuthenticated.value) {
    return navigateTo('/login')
  }
})
