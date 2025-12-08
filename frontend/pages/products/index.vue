<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">Products</h1>

        <div v-if="loading" class="text-center py-12">
          <p class="text-gray-600">Loading products...</p>
        </div>

        <div v-else-if="error" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
          {{ error }}
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div v-for="product in products" :key="product.id" class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
            <img :src="product.image_url" :alt="product.name" class="w-full h-48 object-cover" />
            <div class="p-6">
              <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ product.name }}</h3>
              <p class="text-gray-600 text-sm mb-4">{{ product.description }}</p>
              <div class="flex items-center justify-between">
                <span class="text-2xl font-bold text-indigo-600">${{ product.price }}</span>
                <span v-if="product.stock > 0" class="text-sm text-gray-500">Stock: {{ product.stock }}</span>
                <span v-else class="text-sm text-red-500 font-medium">Out of Stock</span>
              </div>
              <NuxtLink
                :to="`/products/${product.id}`"
                class="mt-4 block w-full text-center py-2 px-4 rounded-md transition-colors"
                :class="product.stock > 0 ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-gray-300 text-gray-500 cursor-not-allowed'"
              >
                {{ product.stock > 0 ? "View Details" : "Out of Stock" }}
              </NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
const { apiFetch } = useApi();
const products = ref([]);
const loading = ref(true);
const error = ref("");

onMounted(async () => {
  try {
    products.value = await apiFetch("/products");
  } catch (err) {
    error.value = err.message || "Failed to load products";
  } finally {
    loading.value = false;
  }
});
</script>
