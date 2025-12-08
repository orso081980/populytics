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
                <dl class="space-y-2">
                  <div>
                    <dt class="text-sm text-gray-500">Order ID</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.order_id }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Order Date</dt>
                    <dd class="text-base font-medium text-gray-900">
                      {{ new Date(order.created_at).toLocaleDateString() }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Customer ID</dt>
                    <dd class="text-base font-medium text-gray-900">{{ order.user_id }}</dd>
                  </div>
                </dl>
              </div>

              <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Items</h2>

                <!-- New multi-item structure -->
                <div v-if="order.items && order.items.length > 0" class="space-y-4">
                  <div v-for="item in order.items" :key="item.id" class="flex gap-4 p-4 border rounded-lg">
                    <img :src="item.product.image_url" :alt="item.product.name" class="w-24 h-24 object-cover rounded-md" />
                    <div class="flex-1">
                      <h3 class="font-medium text-gray-900">{{ item.product.name }}</h3>
                      <p class="text-sm text-gray-600 mt-1">{{ item.product.description }}</p>
                      <div class="mt-2 text-sm">
                        <p>Quantity: {{ item.quantity }}</p>
                        <p>Price: €{{ item.price_per_unit }} each</p>
                        <p class="font-semibold">Subtotal: €{{ item.total_price }}</p>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Fallback for old single-product orders -->
                <div v-else-if="order.product" class="flex gap-4">
                  <img :src="order.product.image_url" :alt="order.product.name" class="w-24 h-24 object-cover rounded-md" />
                  <div>
                    <h3 class="font-medium text-gray-900">{{ order.product.name }}</h3>
                    <p class="text-sm text-gray-600 mt-1">{{ order.product.description }}</p>
                  </div>
                </div>
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Summary</h2>

              <!-- New structure with items -->
              <div v-if="order.items && order.items.length > 0">
                <div v-for="item in order.items" :key="item.id" class="flex justify-between text-sm py-1">
                  <span>{{ item.product.name }} ({{ item.quantity }}x)</span>
                  <span>€{{ item.total_price }}</span>
                </div>
                <div class="flex justify-between text-lg font-bold border-t pt-2 mt-2">
                  <dt class="text-gray-900">Total Amount</dt>
                  <dd class="text-indigo-600">€{{ order.total_amount }}</dd>
                </div>
              </div>

              <!-- Fallback for old single-product orders -->
              <dl v-else class="space-y-2">
                <div class="flex justify-between">
                  <dt class="text-gray-600">Quantity</dt>
                  <dd class="font-medium text-gray-900">{{ order.quantity || "N/A" }}</dd>
                </div>
                <div class="flex justify-between">
                  <dt class="text-gray-600">Price per Unit</dt>
                  <dd class="font-medium text-gray-900">€{{ order.price_per_unit || "N/A" }}</dd>
                </div>
                <div class="flex justify-between text-lg font-bold border-t pt-2">
                  <dt class="text-gray-900">Total Amount</dt>
                  <dd class="text-indigo-600">€{{ order.total_amount }}</dd>
                </div>
              </dl>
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

const order = ref(null);
const loading = ref(true);
const error = ref("");

onMounted(async () => {
  try {
    order.value = await apiFetch(`/orders/${route.params.id}`);
  } catch (err) {
    error.value = err.message || "Failed to load order";
  } finally {
    loading.value = false;
  }
});
</script>
