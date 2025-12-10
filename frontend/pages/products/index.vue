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
          <div
            v-for="product in paginatedProducts.data"
            :key="product.id"
            class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow"
          >
            <img :src="product.image_url" :alt="product.name" class="w-full h-48 object-cover" />
            <div class="p-6">
              <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ product.name }}</h3>
              <p class="text-gray-600 text-sm mb-4">{{ product.description }}</p>
              <div class="flex items-center justify-between">
                <span class="text-2xl font-bold text-indigo-600">€{{ product.price }}</span>
                <span v-if="product.stock > 0" class="text-sm text-gray-500">Stock: {{ product.stock }}</span>
                <span v-else class="text-sm text-red-500 font-medium">Out of Stock</span>
              </div>
              <NuxtLink
                :to="`/product/${product.id}`"
                class="mt-4 block w-full text-center py-2 px-4 rounded-md transition-colors"
                :class="product.stock > 0 ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-gray-300 text-gray-500 cursor-not-allowed'"
              >
                {{ product.stock > 0 ? "View Details" : "Out of Stock" }}
              </NuxtLink>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="!loading && !error && paginatedProducts.last_page > 1" class="mt-8 flex items-center justify-center gap-2">
          <NuxtLink
            :to="
              paginatedProducts.current_page > 1
                ? paginatedProducts.current_page === 2
                  ? '/products'
                  : `/products/${paginatedProducts.current_page - 1}`
                : '/products'
            "
            :class="[
              'px-4 py-2 border rounded-md',
              paginatedProducts.current_page === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
            ]"
          >
            Previous
          </NuxtLink>
          <NuxtLink
            v-for="page in visiblePages"
            :key="page"
            :to="page === 1 ? '/products' : `/products/${page}`"
            :class="['px-4 py-2 border rounded-md', page === paginatedProducts.current_page ? 'bg-indigo-600 text-white' : 'hover:bg-gray-50']"
          >
            {{ page }}
          </NuxtLink>
          <NuxtLink
            :to="
              paginatedProducts.current_page < paginatedProducts.last_page
                ? `/products/${paginatedProducts.current_page + 1}`
                : `/products/${paginatedProducts.current_page}`
            "
            :class="[
              'px-4 py-2 border rounded-md',
              paginatedProducts.current_page === paginatedProducts.last_page ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
            ]"
          >
            Next
          </NuxtLink>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
const { apiFetch } = useApi();
const paginatedProducts = ref({ data: [], current_page: 1, last_page: 1 });
const loading = ref(true);
const error = ref("");

const visiblePages = computed(() => {
  const pages = [];
  const current = paginatedProducts.value.current_page;
  const last = paginatedProducts.value.last_page;
  const start = Math.max(1, current - 2);
  const end = Math.min(last, current + 2);
  for (let i = start; i <= end; i++) {
    pages.push(i);
  }
  return pages;
});

const fetchProducts = async (page = 1) => {
  try {
    loading.value = true;
    const url = page > 1 ? `/products/${page}` : "/products";
    paginatedProducts.value = await apiFetch(url);
  } catch (err) {
    error.value = err.message || "Failed to load products";
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchProducts();
});
</script>
