<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <NuxtLink to="/admin/orders" class="text-indigo-600 hover:text-indigo-700 mb-4 inline-block"> ← Back to Orders </NuxtLink>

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
                :class="[
                  'px-4 py-2 text-sm font-medium rounded-full',
                  order.status === 'COMPLETED'
                    ? 'bg-green-100 text-green-800'
                    : order.status === 'PROCESSING'
                    ? 'bg-blue-100 text-blue-800'
                    : order.status === 'ACCEPTED'
                    ? 'bg-yellow-100 text-yellow-800'
                    : 'bg-red-100 text-red-800',
                ]"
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
                    <dd class="text-base font-medium text-gray-900">€{{ order.total_amount }}</dd>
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
                  <div v-if="order.user">
                    <NuxtLink :to="`/admin/user/${order.user_id}`" class="text-indigo-600 hover:text-indigo-700 text-sm"> View User Profile → </NuxtLink>
                  </div>
                </dl>
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Items</h2>
              <div class="space-y-4">
                <div v-for="item in order.items" :key="item.id" class="flex items-center gap-4 p-4 bg-gray-50 rounded-lg">
                  <img :src="item.product?.image_url" :alt="item.product?.name" class="w-20 h-20 object-cover rounded" />
                  <div class="flex-1">
                    <h3 class="font-medium text-gray-900">{{ item.product?.name || "Product N/A" }}</h3>
                    <p class="text-sm text-gray-600">Price: €{{ item.price_per_unit }}</p>
                    <p class="text-sm text-gray-600">Quantity: {{ item.quantity }}</p>
                  </div>
                  <div class="text-right">
                    <p class="font-semibold text-gray-900">€{{ (item.price_per_unit * item.quantity).toFixed(2) }}</p>
                  </div>
                </div>
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Update Status</h2>
              <div class="flex gap-4 items-center">
                <select
                  v-model="newStatus"
                  class="px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                >
                  <option value="ACCEPTED">ACCEPTED</option>
                  <option value="PROCESSING">PROCESSING</option>
                  <option value="COMPLETED">COMPLETED</option>
                  <option value="CANCELLED">CANCELLED</option>
                </select>
                <button
                  @click="updateStatus"
                  :disabled="updating || newStatus === order.status"
                  class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ updating ? "Updating..." : "Update Status" }}
                </button>
              </div>
              <div v-if="updateSuccess" class="mt-4 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded"> Status updated successfully! </div>
              <div v-if="updateError" class="mt-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
                {{ updateError }}
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Actions</h2>
              <div class="flex gap-4">
                <NuxtLink to="/admin/orders" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200"> Back to Orders List </NuxtLink>
                <button @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700"> Delete Order </button>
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
  middleware: ["auth", "admin"],
});

const route = useRoute();
const router = useRouter();
const { apiFetch } = useApi();
const { formatDateTime } = useDateFormatter();

const order = ref(null);
const loading = ref(true);
const error = ref("");
const newStatus = ref("");
const updating = ref(false);
const updateSuccess = ref(false);
const updateError = ref("");

onMounted(async () => {
  console.log("Admin order detail page mounted, order ID:", route.params.orderId);
  try {
    order.value = await apiFetch(`/admin/order/${route.params.orderId}`);
    console.log("Order loaded successfully:", order.value);
    newStatus.value = order.value.status;
  } catch (err) {
    console.error("Error loading order:", err);
    error.value = err.message || "Failed to load order";
  } finally {
    loading.value = false;
  }
});

const updateStatus = async () => {
  try {
    updating.value = true;
    updateSuccess.value = false;
    updateError.value = "";

    const response = await apiFetch(`/admin/order/${route.params.orderId}`, {
      method: "PUT",
      body: JSON.stringify({ status: newStatus.value }),
    });

    order.value = response.order;
    updateSuccess.value = true;

    setTimeout(() => {
      updateSuccess.value = false;
    }, 3000);
  } catch (err) {
    updateError.value = err.message || "Failed to update status";
  } finally {
    updating.value = false;
  }
};

const confirmDelete = async () => {
  if (confirm(`Are you sure you want to delete order ${order.value.order_id}?`)) {
    try {
      await apiFetch(`/admin/order/${route.params.orderId}`, {
        method: "DELETE",
      });
      router.push("/admin/orders");
    } catch (err) {
      error.value = err.message || "Failed to delete order";
    }
  }
};
</script>
