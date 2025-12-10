<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50 py-8">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">Shopping Cart</h1>

        <div v-if="cartItems.length === 0" class="bg-white rounded-lg shadow-md p-8 text-center">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"
            />
          </svg>
          <p class="text-gray-600 mb-4">Your cart is empty</p>
          <NuxtLink to="/products" class="inline-block px-6 py-3 bg-indigo-600 text-white rounded-md hover:bg-indigo-700"> Continue Shopping </NuxtLink>
        </div>

        <div v-else class="space-y-6">
          <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div v-for="item in cartItems" :key="item.product.id" class="p-6 border-b last:border-b-0">
              <div class="flex items-center gap-4">
                <img :src="item.product.image_url" :alt="item.product.name" class="w-24 h-24 object-cover rounded" />
                <div class="flex-1">
                  <h3 class="text-lg font-semibold text-gray-900">{{ item.product.name }}</h3>
                  <p class="text-sm text-gray-600 mt-1">€{{ item.product.price }} each</p>
                  <div class="flex items-center gap-4 mt-3">
                    <div class="flex items-center border rounded">
                      <button
                        @click="updateQuantity(item.product.id, item.quantity - 1)"
                        :disabled="item.quantity <= 1"
                        class="px-3 py-1 hover:bg-gray-100 disabled:opacity-50"
                      >
                        -
                      </button>
                      <span class="px-4 py-1 border-x">{{ item.quantity }}</span>
                      <button
                        @click="updateQuantity(item.product.id, item.quantity + 1)"
                        :disabled="item.quantity >= item.product.stock"
                        class="px-3 py-1 hover:bg-gray-100 disabled:opacity-50"
                      >
                        +
                      </button>
                    </div>
                    <button @click="removeFromCart(item.product.id)" class="text-red-600 hover:text-red-800 text-sm"> Remove </button>
                  </div>
                </div>
                <div class="text-right">
                  <p class="text-lg font-bold text-gray-900">€{{ (item.product.price * item.quantity).toFixed(2) }}</p>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-4">
              <span class="text-lg font-semibold text-gray-900">Total</span>
              <span class="text-2xl font-bold text-indigo-600">€{{ cartTotal.toFixed(2) }}</span>
            </div>

            <div v-if="error" class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">
              {{ error }}
            </div>

            <button
              @click="placeOrder"
              :disabled="placing || cartItems.length === 0"
              class="w-full py-3 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed font-medium"
            >
              {{ placing ? "Placing Order..." : "Place Order" }}
            </button>

            <NuxtLink to="/products" class="block text-center mt-4 text-indigo-600 hover:text-indigo-800 text-sm"> Continue Shopping </NuxtLink>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
definePageMeta({
  middleware: "auth",
});

const { cartItems, cartTotal, removeFromCart, updateQuantity, clearCart } = useCart();
const { apiFetch } = useApi();

const placing = ref(false);
const error = ref("");

const placeOrder = async () => {
  if (cartItems.value.length === 0) return;

  placing.value = true;
  error.value = "";

  try {
    // Create one order with all cart items
    const orderData = {
      items: cartItems.value.map((item) => ({
        product_id: item.product.id,
        quantity: item.quantity,
      })),
    };

    await apiFetch("/orders", {
      method: "POST",
      body: JSON.stringify(orderData),
    });

    clearCart();
    navigateTo("/orders");
  } catch (err) {
    error.value = err.message || "Failed to place order. Please try again.";
  } finally {
    placing.value = false;
  }
};
</script>
