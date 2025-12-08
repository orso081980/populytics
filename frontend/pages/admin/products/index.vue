<template>
  <NuxtLayout name="default">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Manage Products</h1>
        <button @click="showCreateModal = true" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700"> Add Product </button>
      </div>

      <div v-if="loading" class="text-center py-12">
        <p class="text-gray-500">Loading products...</p>
      </div>

      <div v-else-if="error" class="bg-red-50 text-red-700 p-4 rounded-md mb-6">
        {{ error }}
      </div>

      <div v-else class="bg-white shadow-md rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="product in paginatedProducts.data" :key="product.id">
              <td class="px-6 py-4 whitespace-nowrap">
                <img :src="product.image_url" :alt="product.name" class="h-12 w-12 object-cover rounded" />
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ product.id }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ product.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">€{{ product.price }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ product.stock }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-3">
                <NuxtLink :to="`/product/${product.id}`" class="text-blue-600 hover:text-blue-900">View</NuxtLink>
                <button @click="editProduct(product)" class="text-indigo-600 hover:text-indigo-900"> Edit </button>
                <button @click="deleteProduct(product.id)" class="text-red-600 hover:text-red-900"> Delete </button>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="paginatedProducts.last_page > 1" class="px-6 py-4 border-t flex items-center justify-between">
          <div class="text-sm text-gray-700">
            Showing {{ paginatedProducts.from }} to {{ paginatedProducts.to }} of {{ paginatedProducts.total }} products
          </div>
          <div class="flex gap-2">
            <NuxtLink
              :to="
                paginatedProducts.current_page > 1
                  ? paginatedProducts.current_page === 2
                    ? '/admin/products'
                    : `/admin/products/${paginatedProducts.current_page - 1}`
                  : '/admin/products'
              "
              :class="[
                'px-3 py-1 border rounded-md',
                paginatedProducts.current_page === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
              ]"
            >
              Previous
            </NuxtLink>
            <NuxtLink
              v-for="page in visiblePages"
              :key="page"
              :to="page === 1 ? '/admin/products' : `/admin/products/${page}`"
              :class="['px-3 py-1 border rounded-md', page === paginatedProducts.current_page ? 'bg-indigo-600 text-white' : 'hover:bg-gray-50']"
            >
              {{ page }}
            </NuxtLink>
            <NuxtLink
              :to="
                paginatedProducts.current_page < paginatedProducts.last_page
                  ? `/admin/products/${paginatedProducts.current_page + 1}`
                  : `/admin/products/${paginatedProducts.current_page}`
              "
              :class="[
                'px-3 py-1 border rounded-md',
                paginatedProducts.current_page === paginatedProducts.last_page ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
              ]"
            >
              Next
            </NuxtLink>
          </div>
        </div>
      </div>

      <!-- Create/Edit Modal -->
      <div v-if="showCreateModal || editingProduct" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full">
          <h2 class="text-xl font-bold mb-4">{{ editingProduct ? "Edit Product" : "Create Product" }}</h2>
          <form @submit.prevent="saveProduct">
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                <input v-model="productForm.name" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea v-model="productForm.description" required rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md"></textarea>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Price</label>
                <input v-model="productForm.price" type="number" step="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Stock</label>
                <input v-model="productForm.stock" type="number" required class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Image URL</label>
                <input v-model="productForm.image_url" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
            </div>
            <div class="flex justify-end space-x-3 mt-6">
              <button type="button" @click="closeModal" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"> Cancel </button>
              <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                {{ editingProduct ? "Update" : "Create" }}
              </button>
            </div>
          </form>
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
const { isAdmin } = useAuth();

const paginatedProducts = ref({ data: [], current_page: 1, last_page: 1, from: 0, to: 0, total: 0 });
const loading = ref(true);
const error = ref(null);
const showCreateModal = ref(false);
const editingProduct = ref(null);
const productForm = ref({
  name: "",
  description: "",
  price: "",
  stock: "",
  image_url: "",
});

const visiblePages = computed(() => {
  const pages = [];
  const current = paginatedProducts.value.current_page;
  const last = paginatedProducts.value.last_page;
  const start = Math.max(1, current - 2);
  const end = Math.min(last, current + 2);
  for (let i = start; i <= end; i++) {
    pages.push(i);
  }
  return pages;
});

// Redirect if not admin
if (!isAdmin.value) {
  navigateTo("/");
}

const fetchProducts = async (page = 1) => {
  try {
    loading.value = true;
    const url = page > 1 ? `/admin/products/${page}` : "/admin/products";
    paginatedProducts.value = await apiFetch(url);
  } catch (err) {
    error.value = err.message || "Failed to load products";
  } finally {
    loading.value = false;
  }
};

const editProduct = (product) => {
  editingProduct.value = product;
  productForm.value = { ...product };
};

const closeModal = () => {
  showCreateModal.value = false;
  editingProduct.value = null;
  productForm.value = {
    name: "",
    description: "",
    price: "",
    stock: "",
    image_url: "",
  };
};

const saveProduct = async () => {
  try {
    if (editingProduct.value) {
      await apiFetch(`/admin/product/${editingProduct.value.id}`, {
        method: "PUT",
        body: JSON.stringify(productForm.value),
      });
    } else {
      await apiFetch("/admin/products", {
        method: "POST",
        body: JSON.stringify(productForm.value),
      });
    }
    closeModal();
    await fetchProducts();
  } catch (err) {
    error.value = err.message || "Failed to save product";
  }
};

const deleteProduct = async (id) => {
  if (!confirm("Are you sure you want to delete this product?")) return;

  try {
    await apiFetch(`/admin/product/${id}`, {
      method: "DELETE",
    });
    await fetchProducts();
  } catch (err) {
    error.value = err.message || "Failed to delete product";
  }
};

onMounted(() => {
  fetchProducts();
});
</script>
