<template>
  <NuxtLayout name="default">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Manage Orders</h1>
        <NuxtLink to="/admin/orders" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700"> Back to Page 1 </NuxtLink>
      </div>

      <div v-if="loading" class="text-center py-12">
        <p class="text-gray-500">Loading orders...</p>
      </div>

      <div v-else-if="error" class="bg-red-50 text-red-700 p-4 rounded-md mb-6">
        {{ error }}
      </div>

      <div v-else class="bg-white shadow-md rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="order in paginatedOrders.data" :key="order.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.id }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.user.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.items ? order.items.length : 0 }} item(s)</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">€{{ order.total_price }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm">
                <span
                  :class="[
                    'px-2 py-1 rounded-full text-xs',
                    order.status === 'completed' ? 'bg-green-100 text-green-800' : '',
                    order.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '',
                    order.status === 'cancelled' ? 'bg-red-100 text-red-800' : '',
                  ]"
                >
                  {{ order.status }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ new Date(order.created_at).toLocaleDateString() }}
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="paginatedOrders.last_page > 1" class="px-6 py-4 border-t flex items-center justify-between">
          <div class="text-sm text-gray-700"> Showing {{ paginatedOrders.from }} to {{ paginatedOrders.to }} of {{ paginatedOrders.total }} orders </div>
          <div class="flex gap-2">
            <NuxtLink
              :to="currentPage > 1 ? (currentPage === 2 ? '/admin/orders' : `/admin/orders/${currentPage - 1}`) : '/admin/orders'"
              :class="['px-3 py-1 border rounded-md', currentPage === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50']"
            >
              Previous
            </NuxtLink>
            <NuxtLink
              v-for="page in visiblePages"
              :key="page"
              :to="page === 1 ? '/admin/orders' : `/admin/orders/${page}`"
              :class="['px-3 py-1 border rounded-md', page === currentPage ? 'bg-indigo-600 text-white' : 'hover:bg-gray-50']"
            >
              {{ page }}
            </NuxtLink>
            <NuxtLink
              :to="currentPage < paginatedOrders.last_page ? `/admin/orders/${currentPage + 1}` : `/admin/orders/${currentPage}`"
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
  middleware: ["auth", "admin"],
});

const route = useRoute();
const { apiFetch } = useApi();
const { isAdmin } = useAuth();

const paginatedOrders = ref({ data: [], current_page: 1, last_page: 1 });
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

if (!isAdmin.value) {
  navigateTo("/");
}

const fetchOrders = async () => {
  try {
    loading.value = true;
    const page = currentPage.value;
    const url = page > 1 ? `/admin/orders/${page}` : "/admin/orders";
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
