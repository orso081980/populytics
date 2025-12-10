<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <NuxtLink to="/orders" class="text-indigo-600 hover:text-indigo-700 mb-4 inline-block"> ← Back to Orders </NuxtLink>

        <div v-if="loading" class="text-center py-12">
          <p class="text-gray-600">Loading order...</p>
        </div>

        <div v-else-if="error" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
          {{ error }}
        </div>

        <div v-else-if="order" class="bg-white rounded-lg shadow-md overflow-hidden">
          <div class="p-8">
            <div class="flex items-center justify-between mb-6">
              <h1 class="text-3xl font-bold text-gray-900">Order Details</h1>
              <span
                class="px-4 py-2 text-sm font-medium rounded-full"
                :class="{
                  'bg-green-100 text-green-800': order.status === 'ACCEPTED',
                  'bg-blue-100 text-blue-800': order.status === 'PROCESSING',
                  'bg-gray-100 text-gray-800': order.status === 'COMPLETED',
                }"
              >
                {{ order.status }}
              </span>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
              <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Information</h2>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm text-gray-500">Order ID</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.order_id }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Database ID</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.id }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Total Amount</dt>
                    <dd class="text-base font-medium text-gray-900">€{{ Number(order.total_amount).toFixed(2) }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Order Date</dt>
                    <dd class="text-base font-medium text-gray-900">
                      {{ formatDateTime(order.created_at) }}
                    </dd>
                  </div>
                </dl>
              </div>

              <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Customer Information</h2>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm text-gray-500">Customer Name</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.user?.name || "N/A" }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Email</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.user?.email || "N/A" }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">User ID</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.user_id }}</dd>
                  </div>
                </dl>
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Items</h2>
              <div class="space-y-4">
                <div v-for="item in order.items.filter((item) => item.product)" :key="item.id" class="flex items-center gap-4 p-4 bg-gray-50 rounded-lg">
                  <img :src="item.product?.image_url" :alt="item.product?.name" class="w-20 h-20 object-cover rounded" />
                  <div class="flex-1">
                    <h3 class="font-medium text-gray-900">{{ item.product?.name || "Product N/A" }}</h3>
                    <p class="text-sm text-gray-600">Price: €{{ Number(item.price_per_unit).toFixed(2) }}</p>
                    <p class="text-sm text-gray-600">Quantity: {{ item.quantity }}</p>
                  </div>
                  <div class="text-right">
                    <p class="font-semibold text-gray-900">€{{ (item.price_per_unit * item.quantity).toFixed(2) }}</p>
                  </div>
                </div>
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Summary</h2>
              <div class="flex justify-between text-lg font-bold">
                <dt class="text-gray-900">Total Amount</dt>
                <dd class="text-indigo-600">€{{ Number(order.total_amount).toFixed(2) }}</dd>
              </div>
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

const route = useRoute();
const { apiFetch } = useApi();
const { formatDateTime } = useDateFormatter();

const order = ref(null);
const loading = ref(true);
const error = ref("");

onMounted(async () => {
  try {
    order.value = await apiFetch(`/order/${route.params.orderId}`);
  } catch (err) {
    error.value = err.message || "Failed to load order";
  } finally {
    loading.value = false;
  }
});
</script>
