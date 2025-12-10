<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">My Orders</h1>

        <div v-if="loading" class="text-center py-12">
          <p class="text-gray-600">Loading orders...</p>
        </div>

        <div v-else-if="error" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
          {{ error }}
        </div>

        <div v-else-if="paginatedOrders.data.length === 0" class="text-center py-12">
          <p class="text-gray-600 mb-4">No orders found on this page.</p>
          <NuxtLink to="/orders" class="text-indigo-600 hover:text-indigo-700"> Back to Orders </NuxtLink>
        </div>

        <div v-else class="space-y-4">
          <div v-for="order in paginatedOrders.data" :key="order.id" class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-4 mb-2">
                  <h3 class="text-lg font-semibold text-gray-900">Order #{{ order.order_id }}</h3>
                  <span
                    class="px-3 py-1 text-xs font-medium rounded-full"
                    :class="{
                      'bg-green-100 text-green-800': order.status === 'ACCEPTED',
                      'bg-blue-100 text-blue-800': order.status === 'PROCESSING',
                      'bg-gray-100 text-gray-800': order.status === 'COMPLETED',
                    }"
                  >
                    {{ order.status }}
                  </span>
                </div>

                <!-- Display order items -->
                <div v-if="order.items && order.items.length > 0" class="mb-3">
                  <div v-for="item in order.items.filter((item) => item.product)" :key="item.id" class="flex items-center gap-3 mb-2">
                    <img
                      :src="item.product?.image_url || '/placeholder-product.jpg'"
                      :alt="item.product?.name || 'Product'"
                      class="w-12 h-12 object-cover rounded"
                    />
                    <div>
                      <p class="text-gray-800 font-medium">{{ item.product?.name || "Product N/A" }}</p>
                      <p class="text-sm text-gray-500">Quantity: {{ item.quantity }} × €{{ Number(item.price_per_unit).toFixed(2) }}</p>
                    </div>
                  </div>
                </div>

                <!-- Fallback for old single-product orders -->
                <div v-else-if="order.product" class="mb-3">
                  <p class="text-gray-600">{{ order.product.name }}</p>
                  <div class="text-sm text-gray-500">
                    <p>Quantity: {{ order.quantity }}</p>
                    <p>Price per unit: €{{ Number(order.price_per_unit).toFixed(2) }}</p>
                  </div>
                </div>

                <div class="text-sm text-gray-500">
                  <p class="font-semibold">Total: €{{ Number(order.total_amount).toFixed(2) }}</p>
                  <p>Ordered: {{ formatDate(order.created_at) }}</p>
                </div>
              </div>
              <NuxtLink :to="`/order/${order.order_id}`" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium"> View Details → </NuxtLink>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="paginatedOrders.last_page > 1" class="mt-8 flex items-center justify-center">
          <div class="flex gap-2">
            <NuxtLink
              :to="currentPage > 1 ? (currentPage === 2 ? '/orders' : `/orders/${currentPage - 1}`) : '/orders'"
              :class="['px-3 py-1 border rounded-md', currentPage === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50']"
            >
              Previous
            </NuxtLink>
            <NuxtLink
              v-for="page in visiblePages"
              :key="page"
              :to="page === 1 ? '/orders' : `/orders/${page}`"
              :class="['px-3 py-1 border rounded-md', page === currentPage ? 'bg-indigo-600 text-white' : 'hover:bg-gray-50']"
            >
              {{ page }}
            </NuxtLink>
            <NuxtLink
              :to="currentPage < paginatedOrders.last_page ? `/orders/${currentPage + 1}` : `/orders/${currentPage}`"
              :class="[
                'px-3 py-1 border rounded-md',
                currentPage === paginatedOrders.last_page ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
              ]"
            >
              Next
            </NuxtLink>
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

const route = useRoute();
const { apiFetch } = useApi();
const { formatDate } = useDateFormatter();

const paginatedOrders = ref({ data: [], current_page: 1, last_page: 1, from: 0, to: 0, total: 0 });
const loading = ref(true);
const error = ref("");

const currentPage = computed(() => {
  const page = parseInt(route.params.page);
  return isNaN(page) ? 1 : page;
});

const visiblePages = computed(() => {
  const pages = [];
  const current = currentPage.value;
  const last = paginatedOrders.value.last_page;
  const start = Math.max(1, current - 2);
  const end = Math.min(last, current + 2);
  for (let i = start; i <= end; i++) {
    pages.push(i);
  }
  return pages;
});

const fetchOrders = async () => {
  try {
    loading.value = true;
    const page = currentPage.value;
    const timestamp = Date.now();
    const url = page > 1 ? `/orders/${page}?_=${timestamp}` : `/orders?_=${timestamp}`;
    paginatedOrders.value = await apiFetch(url);
  } catch (err) {
    error.value = err.message || "Failed to load orders";
  } finally {
    loading.value = false;
  }
};

// Watch for route changes
watch(
  () => route.params.page,
  () => {
    fetchOrders();
  }
);

onMounted(() => {
  fetchOrders();
});
</script>
