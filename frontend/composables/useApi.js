export const useApi = () => {
  const config = useRuntimeConfig();
  const apiUrl = config.public.apiUrl || "/api";

  // Detect if we're using Laravel backend (port 8000) or Nuxt backend (relative or port 3000)
  const isLaravelBackend = apiUrl && apiUrl.includes && apiUrl.includes(":8000");

  // Auth tokens are now handled via httpOnly cookies set by the backend
  // No client-side token storage needed for production security
  const getAuthToken = () => {
    // Tokens are in httpOnly cookies - not accessible to JS
    // Backend will automatically include them in requests via credentials: 'include'
    return null;
  };

  const setAuthToken = (token) => {
    // Deprecated: Backend sets httpOnly cookies automatically
    // Keep for backward compatibility during migration
    if (import.meta.client && token) {
      console.warn("Client-side token storage is deprecated. Use httpOnly cookies.");
    }
  };

  const removeAuthToken = () => {
    // Cookies are cleared by backend /logout endpoint
    // No client-side action needed
  };

  // Initialize CSRF token for Laravel/Sanctum SPA
  const initCsrf = async () => {
    // Only initialize CSRF for Laravel backend
    if (!isLaravelBackend) {
      return;
    }

    // CSRF initialization must happen on client-side only
    if (!import.meta.client) {
      return;
    }

    try {
      const baseUrl = apiUrl.replace("/api", "");
      const response = await fetch(`${baseUrl}/sanctum/csrf-cookie`, {
        method: "GET",
        credentials: "include",
        headers: {
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
      });

      if (!response.ok) {
        throw new Error(`CSRF request failed: ${response.status}`);
      }
    } catch (error) {
      console.error("CSRF initialization failed:", error);
      throw error;
    }
  };

  const apiFetch = async (endpoint, options = {}) => {
    const headers = {
      "Content-Type": "application/json",
      Accept: "application/json",
      ...options.headers,
    };

    // Add Laravel-specific headers if using Laravel backend
    if (isLaravelBackend) {
      headers["X-Requested-With"] = "XMLHttpRequest";
    }

    const fetchOptions = {
      ...options,
      headers,
      // Always include credentials for httpOnly cookie auth
      credentials: "include",
    };

    const response = await fetch(`${apiUrl}${endpoint}`, fetchOptions);

    if (!response.ok) {
      const error = await response.json().catch(() => ({ message: "An error occurred" }));
      throw error;
    }

    return response.json();
  };

  return {
    apiFetch,
    setAuthToken,
    removeAuthToken,
    getAuthToken,
    initCsrf,
    isLaravelBackend,
  };
};
