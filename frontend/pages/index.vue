<template>
  <NuxtLayout name="default">
    <div class="min-h-screen flex items-center justify-center bg-gray-50">
      <div class="text-center">
        <h1 class="text-6xl font-bold text-indigo-600 mb-4">Welcome to My Shop</h1>
        <p class="text-xl text-gray-600 mb-8">Discover amazing products at great prices</p>
        <div class="space-x-4">
          <NuxtLink to="/products" class="inline-block bg-indigo-600 text-white px-8 py-3 rounded-md font-medium hover:bg-indigo-700 transition-colors">
            Browse Products
          </NuxtLink>
          <NuxtLink
            v-if="!isAuthenticated"
            to="/register"
            class="inline-block bg-white text-indigo-600 px-8 py-3 rounded-md font-medium border-2 border-indigo-600 hover:bg-indigo-50 transition-colors"
          >
            Get Started
          </NuxtLink>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup>
const { isAuthenticated } = useAuth();
</script>
