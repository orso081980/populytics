// Auto-initialize cart and sync on login
export default defineNuxtPlugin(async () => {
  const { loadCart, syncGuestCart } = useCart();
  const { isAuthenticated } = useAuth();

  // Load cart on app initialization
  if (import.meta.client) {
    await loadCart();

    // Watch for authentication changes to sync guest cart
    watch(isAuthenticated, async (newValue, oldValue) => {
      if (newValue && !oldValue) {
        // User just logged in - sync guest cart
        await syncGuestCart();
      }
    });
  }
});
