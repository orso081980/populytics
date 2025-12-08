<template>
  <NuxtLayout name="default">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Manage Users</h1>
        <button @click="showCreateModal = true" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700"> Add User </button>
      </div>

      <div v-if="loading" class="text-center py-12">
        <p class="text-gray-500">Loading users...</p>
      </div>

      <div v-else-if="error" class="bg-red-50 text-red-700 p-4 rounded-md mb-6">
        {{ error }}
      </div>

      <div v-else class="bg-white shadow-md rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Admin</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Orders</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="user in paginatedUsers.data" :key="user.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ user.id }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ user.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ user.email }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                <span v-if="user.is_admin" class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Yes</span>
                <span v-else class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs">No</span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ user.orders_count || 0 }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-3">
                <button @click="viewUser(user.id)" class="text-blue-600 hover:text-blue-900">View</button>
                <button @click="editUser(user)" class="text-indigo-600 hover:text-indigo-900"> Edit </button>
                <button v-if="user.id !== 1 && user.email !== 'marco@tech-paw.com'" @click="deleteUser(user.id)" class="text-red-600 hover:text-red-900">
                  Delete
                </button>
                <span v-else class="text-gray-400 text-sm"> Protected </span>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="paginatedUsers.last_page > 1" class="px-6 py-4 border-t flex items-center justify-between">
          <div class="text-sm text-gray-700"> Showing {{ paginatedUsers.from }} to {{ paginatedUsers.to }} of {{ paginatedUsers.total }} users </div>
          <div class="flex gap-2">
            <NuxtLink
              :to="
                paginatedUsers.current_page > 1
                  ? paginatedUsers.current_page === 2
                    ? '/admin/users'
                    : `/admin/users/${paginatedUsers.current_page - 1}`
                  : '/admin/users'
              "
              :class="[
                'px-3 py-1 border rounded-md',
                paginatedUsers.current_page === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
              ]"
            >
              Previous
            </NuxtLink>
            <NuxtLink
              v-for="page in visiblePages"
              :key="page"
              :to="page === 1 ? '/admin/users' : `/admin/users/${page}`"
              :class="['px-3 py-1 border rounded-md', page === paginatedUsers.current_page ? 'bg-indigo-600 text-white' : 'hover:bg-gray-50']"
            >
              {{ page }}
            </NuxtLink>
            <NuxtLink
              :to="
                paginatedUsers.current_page < paginatedUsers.last_page
                  ? `/admin/users/${paginatedUsers.current_page + 1}`
                  : `/admin/users/${paginatedUsers.current_page}`
              "
              :class="[
                'px-3 py-1 border rounded-md',
                paginatedUsers.current_page === paginatedUsers.last_page ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'hover:bg-gray-50',
              ]"
            >
              Next
            </NuxtLink>
          </div>
        </div>
      </div>

      <!-- Create/Edit Modal -->
      <div v-if="showCreateModal || editingUser" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full">
          <h2 class="text-xl font-bold mb-4">{{ editingUser ? "Edit User" : "Create User" }}</h2>
          <form @submit.prevent="saveUser">
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                <input v-model="userForm.name" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input v-model="userForm.email" type="email" required class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"> Password {{ editingUser ? "(leave blank to keep current)" : "" }} </label>
                <input v-model="userForm.password" type="password" :required="!editingUser" class="w-full px-3 py-2 border border-gray-300 rounded-md" />
              </div>
              <div class="flex items-center">
                <input v-model="userForm.is_admin" type="checkbox" id="is_admin" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" />
                <label for="is_admin" class="ml-2 block text-sm text-gray-700"> Admin User </label>
              </div>
            </div>
            <div class="flex justify-end space-x-3 mt-6">
              <button type="button" @click="closeModal" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"> Cancel </button>
              <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                {{ editingUser ? "Update" : "Create" }}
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

const paginatedUsers = ref({ data: [], current_page: 1, last_page: 1, from: 0, to: 0, total: 0 });
const loading = ref(true);
const error = ref(null);
const showCreateModal = ref(false);
const editingUser = ref(null);
const userForm = ref({
  name: "",
  email: "",
  password: "",
  is_admin: false,
});

const visiblePages = computed(() => {
  const pages = [];
  const current = paginatedUsers.value.current_page;
  const last = paginatedUsers.value.last_page;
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

const fetchUsers = async (page = 1) => {
  try {
    loading.value = true;
    const url = page > 1 ? `/admin/users/${page}` : "/admin/users";
    paginatedUsers.value = await apiFetch(url);
  } catch (err) {
    error.value = err.message || "Failed to load users";
  } finally {
    loading.value = false;
  }
};

const viewUser = (userId) => {
  console.log("Navigating to user:", userId);
  navigateTo(`/admin/user/${userId}`);
};

const editUser = (user) => {
  editingUser.value = user;
  userForm.value = {
    name: user.name,
    email: user.email,
    password: "",
    is_admin: user.is_admin,
  };
};

const closeModal = () => {
  showCreateModal.value = false;
  editingUser.value = null;
  userForm.value = {
    name: "",
    email: "",
    password: "",
    is_admin: false,
  };
};

const saveUser = async () => {
  try {
    const payload = { ...userForm.value };
    if (editingUser.value && !payload.password) {
      delete payload.password;
    }

    if (editingUser.value) {
      await apiFetch(`/admin/user/${editingUser.value.id}`, {
        method: "PUT",
        body: JSON.stringify(payload),
      });
    } else {
      await apiFetch("/admin/users", {
        method: "POST",
        body: JSON.stringify(payload),
      });
    }
    closeModal();
    await fetchUsers();
  } catch (err) {
    error.value = err.message || "Failed to save user";
  }
};

const deleteUser = async (id) => {
  if (!confirm("Are you sure you want to delete this user?")) return;

  try {
    await apiFetch(`/admin/user/${id}`, {
      method: "DELETE",
    });
    await fetchUsers();
  } catch (err) {
    error.value = err.message || "Failed to delete user";
  }
};

onMounted(() => {
  fetchUsers();
});
</script>
