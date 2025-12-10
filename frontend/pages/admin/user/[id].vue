<template>
  <NuxtLayout name="default">
    <div class="min-h-screen bg-gray-50">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <NuxtLink to="/admin/users" class="text-indigo-600 hover:text-indigo-700 mb-4 inline-block"> ← Back to Users </NuxtLink>

        <div v-if="loading" class="text-center py-12">
          <p class="text-gray-600">Loading user...</p>
        </div>

        <div v-else-if="error" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
          {{ error }}
        </div>

        <div v-else-if="user" class="bg-white rounded-lg shadow-md overflow-hidden">
          <div class="p-8">
            <div class="flex items-center justify-between mb-6">
              <h1 class="text-3xl font-bold text-gray-900">User Details</h1>
              <span v-if="user.is_admin" class="px-4 py-2 text-sm font-medium rounded-full bg-green-100 text-green-800"> Admin </span>
              <span v-else class="px-4 py-2 text-sm font-medium rounded-full bg-gray-100 text-gray-800"> User </span>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
              <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">User Information</h2>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm text-gray-500">User ID</dt>
                    <dd class="text-base font-medium text-gray-900">{{ user.id }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Name</dt>
                    <dd class="text-base font-medium text-gray-900">{{ user.name }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Email</dt>
                    <dd class="text-base font-medium text-gray-900">{{ user.email }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm text-gray-500">Account Created</dt>
                    <dd class="text-base font-medium text-gray-900">
                      {{ formatDateTime(user.created_at) }}
                    </dd>
                  </div>
                  <div v-if="user.email_verified_at">
                    <dt class="text-sm text-gray-500">Email Verified</dt>
                    <dd class="text-base font-medium text-gray-900">
                      {{ formatDateTime(user.email_verified_at) }}
                    </dd>
                  </div>
                </dl>
              </div>

              <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Statistics</h2>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm text-gray-500">Total Orders</dt>
                    <dd class="text-base font-medium text-gray-900">{{ user.orders_count || 0 }}</dd>
                  </div>
                  <div v-if="user.id === 1 || user.email === 'marco@tech-paw.com'">
                    <dt class="text-sm text-gray-500">Protection Status</dt>
                    <dd class="text-base font-medium text-green-600">Protected Admin Account</dd>
                  </div>
                </dl>
              </div>
            </div>

            <div class="mt-8 border-t pt-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Actions</h2>
              <div class="flex gap-4">
                <NuxtLink to="/admin/users" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 transition-colors">
                  Back to Users List
                </NuxtLink>
                <button
                  v-if="user.id !== 1 && user.email !== 'marco@tech-paw.com'"
                  @click="confirmDelete"
                  class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors"
                >
                  Delete User
                </button>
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
const { apiFetch } = useApi();
const { formatDateTime } = useDateFormatter();

const user = ref(null);
const loading = ref(true);
const error = ref("");

onMounted(async () => {
  console.log("Admin user detail page mounted, user ID:", route.params.id);
  try {
    user.value = await apiFetch(`/admin/user/${route.params.id}`);
    console.log("User loaded successfully:", user.value);
  } catch (err) {
    console.error("Error loading user:", err);
    error.value = err.message || "Failed to load user";
  } finally {
    loading.value = false;
  }
});

const confirmDelete = async () => {
  if (!confirm(`Are you sure you want to delete ${user.value.name}?`)) {
    return;
  }

  try {
    await apiFetch(`/admin/user/${user.value.id}`, {
      method: "DELETE",
    });
    navigateTo("/admin/users");
  } catch (err) {
    error.value = err.message || "Failed to delete user";
  }
};
</script>
