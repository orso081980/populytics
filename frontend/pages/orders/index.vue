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

        <div v-else-if="orders.length === 0" class="text-center py-12">
          <p class="text-gray-600 mb-4">You haven't placed any orders yet.</p>
          <NuxtLink to="/products" class="text-indigo-600 hover:text-indigo-700"> Browse Products </NuxtLink>
        </div>

        <div v-else class="space-y-4">
          <div v-for="order in orders" :key="order.id" class="bg-white rounded-lg shadow-md p-6">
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
                  <div v-for="item in order.items" :key="item.id" class="flex items-center gap-3 mb-2">
                    <img :src="item.product.image_url" :alt="item.product.name" class="w-12 h-12 object-cover rounded" />
                    <div>
                      <p class="text-gray-800 font-medium">{{ item.product.name }}</p>
                      <p class="text-sm text-gray-500">Quantity: {{ item.quantity }} × €{{ item.price_per_unit }}</p>
                    </div>
                  </div>
                </div>

                <!-- Fallback for old single-product orders -->
                <div v-else-if="order.product" class="mb-3">
                  <p class="text-gray-600">{{ order.product.name }}</p>
                  <div class="text-sm text-gray-500">
                    <p>Quantity: {{ order.quantity }}</p>
                    <p>Price per unit: €{{ order.price_per_unit }}</p>
                  </div>
                </div>

                <div class="text-sm text-gray-500">
                  <p class="font-semibold">Total: €{{ order.total_amount }}</p>
                  <p>Ordered: {{ new Date(order.created_at).toLocaleDateString() }}</p>
                </div>
              </div>
              <NuxtLink :to="`/orders/${order.order_id}`" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium"> View Details → </NuxtLink>
            </div>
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

const { apiFetch } = useApi();
const orders = ref([]);
const loading = ref(true);
const error = ref("");

onMounted(async () => {
  try {
    orders.value = await apiFetch("/orders");
  } catch (err) {
    error.value = err.message || "Failed to load orders";
  } finally {
    loading.value = false;
  }
});
</script>
