<template>
  <NuxtLayout name="default">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <h1 class="text-3xl font-bold text-gray-900 mb-8">Admin Dashboard</h1>

      <div class="grid md:grid-cols-3 gap-6">
        <NuxtLink to="/admin/orders" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
          <div class="text-indigo-600 text-4xl mb-4">📦</div>
          <h2 class="text-xl font-semibold text-gray-900 mb-2">Manage Orders</h2>
          <p class="text-gray-600">View, update, and delete customer orders</p>
        </NuxtLink>

        <NuxtLink to="/admin/products" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
          <div class="text-indigo-600 text-4xl mb-4">🛍️</div>
          <h2 class="text-xl font-semibold text-gray-900 mb-2">Manage Products</h2>
          <p class="text-gray-600">Create, update, and delete products</p>
        </NuxtLink>

        <NuxtLink to="/admin/users" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
          <div class="text-indigo-600 text-4xl mb-4">👥</div>
          <h2 class="text-xl font-semibold text-gray-900 mb-2">Manage Users</h2>
          <p class="text-gray-600">Create, update, and delete users</p>
        </NuxtLink>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
definePageMeta({
  middleware: "auth",
});

const { isAdmin } = useAuth();

// Redirect if not admin
if (!isAdmin.value) {
  navigateTo("/");
}
</script>
