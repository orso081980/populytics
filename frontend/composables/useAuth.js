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
      return true;
    } catch (error) {
      // Silently handle authentication errors to avoid console noise
      if (error?.statusCode === 401 || error?.message === "Unauthenticated") {
        removeAuthToken();
        user.value = null;
        return false;
      }

      // Log only unexpected errors
      console.error("Unexpected user fetch error:", error);
      removeAuthToken();
      user.value = null;
      return false;
    }
  };

  const checkAuth = async () => {
    const token = getAuthToken();

    // Only attempt auth check if we have a token and no current user
    if (token && !user.value) {
      // Basic token validation - should not be empty or invalid format
      if (typeof token === "string" && token.trim().length > 10) {
        try {
          // Initialize CSRF token for SPA session (Laravel only)
          await initCsrf();
          const success = await fetchUser();

          // If user fetch failed, remove the invalid token
          if (!success) {
            console.debug("Removed invalid authentication token");
          }
        } catch (error) {
          // Silently handle initialization errors and remove bad token
          removeAuthToken();
          console.debug("Auth initialization failed, cleared token");
        }
      } else {
        // Remove malformed token
        removeAuthToken();
        console.debug("Removed malformed authentication token");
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
