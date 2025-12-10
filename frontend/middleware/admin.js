export default defineNuxtRouteMiddleware(async (to, from) => {
  const { isAuthenticated, isAdmin, checkAuth } = useAuth();

  await checkAuth();

  if (!isAuthenticated.value) {
    return navigateTo("/login");
  }

  if (!isAdmin.value) {
    throw createError({
      statusCode: 403,
      statusMessage: "Access denied. Admin privileges required.",
    });
  }
});
