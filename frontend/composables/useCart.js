// Shopping cart composable
const cartItems = ref([]);
const cartOpen = ref(false);

export const useCart = () => {
  // Load cart from localStorage on initialization
  if (process.client && !cartItems.value.length) {
    const saved = localStorage.getItem("cart");
    if (saved) {
      try {
        cartItems.value = JSON.parse(saved);
      } catch (e) {
        console.error("Failed to parse cart", e);
      }
    }
  }

  const saveCart = () => {
    if (process.client) {
      localStorage.setItem("cart", JSON.stringify(cartItems.value));
    }
  };

  const addToCart = (product, quantity = 1) => {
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

    saveCart();
  };

  const removeFromCart = (productId) => {
    const index = cartItems.value.findIndex((item) => item.product.id === productId);
    if (index > -1) {
      cartItems.value.splice(index, 1);
      saveCart();
    }
  };

  const updateQuantity = (productId, quantity) => {
    const item = cartItems.value.find((item) => item.product.id === productId);
    if (item) {
      item.quantity = Math.max(1, Math.min(quantity, item.product.stock));
      saveCart();
    }
  };

  const clearCart = () => {
    cartItems.value = [];
    saveCart();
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
    cartCount,
    cartTotal,
    addToCart,
    removeFromCart,
    updateQuantity,
    clearCart,
    toggleCart,
    closeCart,
    openCart,
  };
};
