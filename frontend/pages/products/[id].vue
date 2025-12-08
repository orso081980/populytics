<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <NuxtLink to="/products" class="text-indigo-600 hover:text-indigo-700 mb-4 inline-block"> ← Back to Products </NuxtLink>

        <div v-if="loading" class="text-center py-12">
          <p class="text-gray-600">Loading product...</p>
        </div>

        <div v-else-if="error" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
          {{ error }}
        </div>

        <div v-else-if="product" class="bg-white rounded-lg shadow-md overflow-hidden">
          <div class="md:flex">
            <div class="md:w-1/2">
              <img :src="product.image_url" :alt="product.name" class="w-full h-full object-cover" />
            </div>
            <div class="md:w-1/2 p-8">
              <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ product.name }}</h1>
              <p class="text-gray-600 mb-6">{{ product.description }}</p>

              <div class="mb-6">
                <p class="text-3xl font-bold text-indigo-600">${{ product.price }}</p>
                <p class="text-sm text-gray-500 mt-1">Stock available: {{ product.stock }}</p>
              </div>

              <div v-if="orderSuccess" class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded mb-4">
                Order placed successfully! Order ID: {{ orderSuccess }}
              </div>

              <div v-if="orderError" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded mb-4">
                {{ orderError }}
              </div>

              <form @submit.prevent="handleOrder" class="space-y-4">
                <div>
                  <label for="quantity" class="block text-sm font-medium text-gray-700 mb-2"> Quantity </label>
                  <input
                    id="quantity"
                    v-model.number="quantity"
                    type="number"
                    min="1"
                    :max="product.stock"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                  />
                </div>

                <div class="bg-gray-50 p-4 rounded-md">
                  <div class="flex justify-between items-center">
                    <span class="text-gray-700">Total:</span>
                    <span class="text-2xl font-bold text-gray-900">${{ (quantity * product.price).toFixed(2) }}</span>
                  </div>
                </div>

                <button
                  type="submit"
                  :disabled="orderLoading || product.stock < 1"
                  class="w-full py-3 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                  :class="product.stock < 1 ? 'bg-gray-400 text-white' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                >
                  {{ product.stock < 1 ? "Out of Stock" : orderLoading ? "Placing Order..." : "Place Order" }}
                </button>
              </form>

              <NuxtLink to="/orders" class="mt-4 block text-center text-indigo-600 hover:text-indigo-700"> View My Orders </NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
const route = useRoute();
const { apiFetch } = useApi();
const { isAuthenticated } = useAuth();

const product = ref(null);
const quantity = ref(1);
const loading = ref(true);
const error = ref("");
const orderLoading = ref(false);
const orderError = ref("");
const orderSuccess = ref("");

onMounted(async () => {
  try {
    product.value = await apiFetch(`/products/${route.params.id}`);
  } catch (err) {
    error.value = err.message || "Failed to load product";
  } finally {
    loading.value = false;
  }
});

const handleOrder = async () => {
  if (!isAuthenticated.value) {
    navigateTo("/login");
    return;
  }

  orderLoading.value = true;
  orderError.value = "";
  orderSuccess.value = "";

  try {
    const response = await apiFetch("/orders", {
      method: "POST",
      body: JSON.stringify({
        product_id: product.value.id,
        quantity: quantity.value,
        price_per_unit: product.value.price,
      }),
    });

    orderSuccess.value = response.order.order_id;
    product.value.stock -= quantity.value;
    quantity.value = 1;
  } catch (err) {
    orderError.value = err.message || "Failed to place order";
  } finally {
    orderLoading.value = false;
  }
};
</script>
