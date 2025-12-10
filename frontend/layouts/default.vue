<template>
  <div>
    <header class="bg-white shadow-sm">
      <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <div class="flex items-center">
            <NuxtLink to="/" class="flex items-center">
              <img width="80" src="/tudelft-logo.svg" alt="logo" />
            </NuxtLink>
            <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
              <NuxtLink to="/products" class="inline-flex items-center px-1 pt-1 text-sm font-medium text-gray-900 hover:text-indigo-600"> Products </NuxtLink>
              <NuxtLink v-if="isAuthenticated" to="/orders" class="inline-flex items-center px-1 pt-1 text-sm font-medium text-gray-900 hover:text-indigo-600">
                My Orders
              </NuxtLink>
              <NuxtLink v-if="isAdmin" to="/admin/" class="inline-flex items-center px-1 pt-1 text-sm font-medium text-red-600 hover:text-red-800">
                Admin
              </NuxtLink>
            </div>
          </div>
          <div class="flex items-center space-x-4">
            <NuxtLink v-if="isAuthenticated" to="/cart" class="relative p-2 text-gray-700 hover:text-indigo-600">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"
                />
              </svg>
              <span
                v-if="cartCount > 0"
                class="absolute -top-1 -right-1 bg-indigo-600 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"
              >
                {{ cartCount }}
              </span>
            </NuxtLink>
            <template v-if="isAuthenticated">
              <span class="text-sm text-gray-700">{{ user?.name }}</span>
              <button @click="handleLogout" class="text-sm font-medium text-gray-700 hover:text-indigo-600"> Logout </button>
            </template>
            <template v-else>
              <NuxtLink to="/login" class="text-sm font-medium text-gray-700 hover:text-indigo-600"> Sign In </NuxtLink>
              <NuxtLink
                to="/register"
                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
              >
                Sign Up
              </NuxtLink>
            </template>
          </div>
        </div>
      </nav>
    </header>

    <main>
      <slot />
    </main>

    <footer class="bg-gray-800 text-white mt-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid md:grid-cols-3 gap-8">
          <div>
            <a href="/"><img width="80" src="/tudelft-logo-white.svg" alt="logo" class="mb-4" /></a>
            <p class="text-gray-400 text-sm"> Modern e-commerce platform built with Laravel and Nuxt. </p>
          </div>
          <div>
            <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
            <ul class="space-y-2 text-sm">
              <li><NuxtLink to="/products" class="text-gray-400 hover:text-white">Products</NuxtLink></li>
              <li v-if="isAuthenticated"><NuxtLink to="/orders" class="text-gray-400 hover:text-white">Orders</NuxtLink></li>
              <li v-if="isAdmin"><NuxtLink to="/admin" class="text-gray-400 hover:text-white">Admin</NuxtLink></li>
            </ul>
          </div>
          <div>
            <h4 class="text-lg font-semibold mb-4">Privacy</h4>
            <p class="text-gray-400 text-sm"> <a href="/">Link to privacy and policy </a></p>
          </div>
        </div>
        <div class="border-t border-gray-700 mt-8 pt-8 text-center text-sm text-gray-400">
          <p>&copy; {{ new Date().getFullYear() }} All rights reserved.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
const { user, isAuthenticated, isAdmin, logout, checkAuth } = useAuth();
const { cartCount } = useCart();

onMounted(() => {
  checkAuth();
});

const handleLogout = async () => {
  await logout();
};
</script>
