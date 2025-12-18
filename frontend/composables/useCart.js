// Production-grade cart composable with server-side persistence
// and localStorage fallback for guest users

export const useCart = () => {
  const { apiFetch } = useApi();
  const { isAuthenticated } = useAuth();

  const cartItems = useState("cart", () => []);
  const cartOpen = useState("cartOpen", () => false);
  const isLoading = useState("cartLoading", () => false);

  // Load cart on initialization (SSR-safe)
  const loadCart = async () => {
    if (isLoading.value) return;

    isLoading.value = true;
    try {
      if (isAuthenticated.value) {
        // Authenticated: fetch from server
        const data = await apiFetch("/cart");
        cartItems.value = data.items || [];
      } else if (import.meta.client) {
        // Guest: load from localStorage (client-side only)
        const saved = localStorage.getItem("guest_cart");
        if (saved) {
          try {
            const parsed = JSON.parse(saved);
            // Validate structure
            if (Array.isArray(parsed)) {
              cartItems.value = parsed;
            }
          } catch (e) {
            console.error("Failed to parse guest cart:", e);
            localStorage.removeItem("guest_cart");
          }
        }
      }
    } catch (error) {
      console.error("Failed to load cart:", error);
    } finally {
      isLoading.value = false;
    }
  };

  // Save cart (server or localStorage)
  const saveCart = async () => {
    try {
      if (isAuthenticated.value) {
        // Authenticated: persist to server
        await apiFetch("/cart", {
          method: "PUT",
          body: JSON.stringify({ items: cartItems.value }),
        });
      } else if (import.meta.client) {
        // Guest: save to localStorage
        localStorage.setItem("guest_cart", JSON.stringify(cartItems.value));
      }
    } catch (error) {
      console.error("Failed to save cart:", error);
      // Graceful degradation: keep in-memory cart even if save fails
    }
  };

  // Sync guest cart to server on login
  const syncGuestCart = async () => {
    if (!import.meta.client) return;

    const guestCart = localStorage.getItem("guest_cart");
    if (!guestCart) return;

    try {
      const guestItems = JSON.parse(guestCart);
      if (!Array.isArray(guestItems) || guestItems.length === 0) {
        localStorage.removeItem("guest_cart");
        return;
      }

      // Merge guest cart with server cart
      await apiFetch("/cart/sync", {
        method: "POST",
        body: JSON.stringify({ guest_items: guestItems }),
      });

      // Clear guest cart after successful sync
      localStorage.removeItem("guest_cart");

      // Reload merged cart from server
      await loadCart();
    } catch (error) {
      console.error("Failed to sync guest cart:", error);
      // Keep guest cart in localStorage if sync fails
    }
  };

  const addToCart = async (product, quantity = 1) => {
    const existingItem = cartItems.value.find((item) => item.product.id === product.id);

    if (existingItem) {
      existingItem.quantity += quantity;
      // Don't exceed available stock
      if (existingItem.quantity > product.stock) {
        existingItem.quantity = product.stock;
      }
    } else {
      cartItems.value.push({
        product,
        quantity: Math.min(quantity, product.stock),
      });
    }

    await saveCart();
  };

  const removeFromCart = async (productId) => {
    const index = cartItems.value.findIndex((item) => item.product.id === productId);
    if (index > -1) {
      cartItems.value.splice(index, 1);
      await saveCart();
    }
  };

  const updateQuantity = async (productId, quantity) => {
    const item = cartItems.value.find((item) => item.product.id === productId);
    if (item) {
      item.quantity = Math.max(1, Math.min(quantity, item.product.stock));
      await saveCart();
    }
  };

  const clearCart = async () => {
    cartItems.value = [];
    await saveCart();
  };

  const toggleCart = () => {
    cartOpen.value = !cartOpen.value;
  };

  const closeCart = () => {
    cartOpen.value = false;
  };

  const openCart = () => {
    cartOpen.value = true;
  };

  const cartCount = computed(() => {
    return cartItems.value.reduce((sum, item) => sum + item.quantity, 0);
  });

  const cartTotal = computed(() => {
    return cartItems.value.reduce((sum, item) => {
      return sum + item.product.price * item.quantity;
    }, 0);
  });

  return {
    cartItems: readonly(cartItems),
    cartOpen: readonly(cartOpen),
    isLoading: readonly(isLoading),
    cartCount,
    cartTotal,
    loadCart,
    syncGuestCart,
    addToCart,
    removeFromCart,
    updateQuantity,
    clearCart,
    toggleCart,
    closeCart,
    openCart,
  };
};
