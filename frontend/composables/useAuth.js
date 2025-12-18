export const useAuth = () => {
  const { apiFetch, initCsrf } = useApi();
  const user = useState("user", () => null);
  const isAuthenticated = computed(() => !!user.value);
  const isAdmin = computed(() => user.value?.is_admin === true);

  const register = async (name, email, password, password_confirmation) => {
    // Initialize CSRF token for SPA authentication
    await initCsrf();

    const data = await apiFetch("/register", {
      method: "POST",
      body: JSON.stringify({ name, email, password, password_confirmation }),
    });

    // Backend sets httpOnly cookie automatically
    user.value = data.user;

    return data;
  };

  const login = async (email, password) => {
    // Initialize CSRF token for SPA authentication
    await initCsrf();

    const data = await apiFetch("/login", {
      method: "POST",
      body: JSON.stringify({ email, password }),
    });

    // Backend sets httpOnly cookie automatically
    user.value = data.user;

    return data;
  };

  const logout = async () => {
    try {
      await apiFetch("/logout", { method: "POST" });
    } catch (error) {
      console.error("Logout error:", error);
    } finally {
      // Backend clears httpOnly cookie
      user.value = null;
      navigateTo("/login");
    }
  };

  const fetchUser = async () => {
    try {
      const data = await apiFetch("/user");
      user.value = data;
      return true;
    } catch (error) {
      // Silently handle authentication errors
      if (error?.statusCode === 401 || error?.message === "Unauthenticated") {
        user.value = null;
        return false;
      }

      // Log only unexpected errors
      console.error("Unexpected user fetch error:", error);
      user.value = null;
      return false;
    }
  };

  const checkAuth = async () => {
    // Check if user is authenticated via httpOnly cookie
    if (!user.value) {
      try {
        // Initialize CSRF token for SPA session
        await initCsrf();
        await fetchUser();
      } catch (error) {
        // Silently handle initialization errors
        console.debug("Auth initialization failed");
      }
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
