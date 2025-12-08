<template>
  <NuxtLayout name="default">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <h1 class="text-3xl font-bold text-gray-900 mb-8">Manage Orders</h1>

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
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="order in orders" :key="order.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.id }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.user?.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.product?.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ order.quantity }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${{ order.total_price }}</td>
              <td class="px-6 py-4 whitespace-nowrap">
                <select v-model="order.status" @change="updateOrderStatus(order)" class="text-sm border-gray-300 rounded-md">
                  <option value="pending">Pending</option>
                  <option value="processing">Processing</option>
                  <option value="completed">Completed</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ new Date(order.created_at).toLocaleDateString() }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <button @click="deleteOrder(order.id)" class="text-red-600 hover:text-red-900"> Delete </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
definePageMeta({
  middleware: "auth",
});

const { apiFetch } = useApi();
const { isAdmin } = useAuth();

const orders = ref([]);
const loading = ref(true);
const error = ref(null);

// Redirect if not admin
if (!isAdmin.value) {
  navigateTo("/");
}

const fetchOrders = async () => {
  try {
    loading.value = true;
    orders.value = await apiFetch("/admin/orders");
  } catch (err) {
    error.value = err.message || "Failed to load orders";
  } finally {
    loading.value = false;
  }
};

const updateOrderStatus = async (order) => {
  try {
    await apiFetch(`/admin/orders/${order.id}`, {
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

const deleteOrder = async (id) => {
  if (!confirm("Are you sure you want to delete this order?")) return;

  try {
    await apiFetch(`/admin/orders/${id}`, {
      method: "DELETE",
    });
    await fetchOrders();
  } catch (err) {
    error.value = err.message || "Failed to delete order";
  }
};

onMounted(() => {
  fetchOrders();
});
</script>
