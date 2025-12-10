export const useAuth = () => {
  const { apiFetch, setAuthToken, removeAuthToken, getAuthToken, initCsrf } = useApi();
  const user = useState("user", () => null);
  const isAuthenticated = computed(() => !!user.value);
  const isAdmin = computed(() => user.value?.is_admin === true);

  const register = async (name, email, password, password_confirmation) => {
    // Initialize CSRF token for SPA authentication (Laravel only)
    await initCsrf();

    const data = await apiFetch("/register", {
      method: "POST",
      body: JSON.stringify({ name, email, password, password_confirmation }),
    });

    setAuthToken(data.token);
    user.value = data.user;

    return data;
  };

  const login = async (email, password) => {
    // Initialize CSRF token for SPA authentication (Laravel only)
    await initCsrf();

    const data = await apiFetch("/login", {
      method: "POST",
      body: JSON.stringify({ email, password }),
    });

    setAuthToken(data.token);
    user.value = data.user;

    return data;
  };

  const logout = async () => {
    try {
      await apiFetch("/logout", { method: "POST" });
    } catch (error) {
      console.error("Logout error:", error);
    } finally {
      removeAuthToken();
      user.value = null;
      navigateTo("/login");
    }
  };

  const fetchUser = async () => {
    try {
      const data = await apiFetch("/user");
      user.value = data;
    } catch (error) {
      console.log("User fetch error:", error.message || error);
      removeAuthToken();
      user.value = null;
    }
  };

  const checkAuth = async () => {
    const token = getAuthToken();
    if (token && !user.value) {
      // Initialize CSRF token for SPA session (Laravel only)
      await initCsrf();
      await fetchUser();
    }
  };

  return {
    user,
    isAuthenticated,
    isAdmin,
    register,
    login,
    logout,
    fetchUser,
    checkAuth,
  };
};
