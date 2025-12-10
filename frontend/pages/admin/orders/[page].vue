<template>
  <NuxtLayout name="default">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Manage Orders</h1>
        <NuxtLink :to="`/admin/orders${currentPage > 1 ? `/${currentPage}` : ''}`" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
          Back to Orders
        </NuxtLink>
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
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="order in paginatedOrders.data" :key="order.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.order_id }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.user?.name }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">
                <!-- New multi-item display -->
                <div v-if="order.items && order.items.length > 0">
                  <div v-for="item in order.items.filter((item) => item.product)" :key="item.id" class="mb-1">
                    <span class="font-medium">{{ item.product?.name }}</span>
                    <span class="text-gray-500">({{ item.quantity }}x)</span>
                  </div>
                </div>
                <!-- Fallback for old single-product orders -->
                <div v-else-if="order.product">
                  <span class="font-medium">{{ order.product.name }}</span>
                  <span class="text-gray-500">({{ order.quantity }}x)</span>
                </div>
                <div v-else class="text-gray-400">No items</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">€{{ Number(order.total_amount).toFixed(2) }}</td>
              <td class="px-6 py-4 whitespace-nowrap">
                <select v-model="order.status" @change="updateOrderStatus(order)" class="text-sm border-gray-300 rounded-md">
                  <option value="ACCEPTED">Accepted</option>
                  <option value="PROCESSING">Processing</option>
                  <option value="COMPLETED">Completed</option>
                  <option value="CANCELLED">Cancelled</option>
                </select>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDate(order.created_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-3">
                <button @click="viewOrder(order.order_id)" class="text-blue-600 hover:text-blue-900">View</button>
                <button @click="deleteOrder(order.order_id)" class="text-red-600 hover:text-red-900"> Delete </button>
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
const { formatDate } = useDateFormatter();

const paginatedOrders = ref({ data: [], current_page: 1, last_page: 1, from: 0, to: 0, total: 0 });
const loading = ref(true);
const error = ref(null);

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
    const timestamp = Date.now();
    const url = page > 1 ? `/admin/orders/${page}?_=${timestamp}` : `/admin/orders?_=${timestamp}`;
    paginatedOrders.value = await apiFetch(url);
  } catch (err) {
    error.value = err.message || "Failed to load orders";
  } finally {
    loading.value = false;
  }
};

const viewOrder = (orderId) => {
  console.log("Navigating to order:", orderId);
  navigateTo(`/admin/order/${orderId}`);
};

const updateOrderStatus = async (order) => {
  try {
    await apiFetch(`/admin/order/${order.order_id}`, {
      method: "PUT",
      body: JSON.stringify({
        status: order.status,
        quantity: order.quantity,
      }),
    });
  } catch (err) {
    error.value = err.message || "Failed to update order";
    await fetchOrders();
  }
};

const deleteOrder = async (orderId) => {
  if (!confirm("Are you sure you want to delete this order?")) return;

  try {
    await apiFetch(`/admin/order/${orderId}`, {
      method: "DELETE",
    });
    await fetchOrders();
  } catch (err) {
    error.value = err.message || "Failed to delete order";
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
