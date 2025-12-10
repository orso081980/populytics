export const useApi = () => {
  const config = useRuntimeConfig();
  const apiUrl = config.public.apiUrl;
  console.log("API URL:", apiUrl);

  // Detect if we're using Laravel backend (port 8000) or Nuxt backend (port 3000)
  const isLaravelBackend = apiUrl.includes(":8000");
  console.log("Backend type:", isLaravelBackend ? "Laravel" : "Nuxt");

  const getAuthToken = () => {
    if (import.meta.client) {
      return localStorage.getItem("auth_token");
    }
    return null;
  };

  const setAuthToken = (token) => {
    if (import.meta.client) {
      localStorage.setItem("auth_token", token);
    }
  };

  const removeAuthToken = () => {
    if (import.meta.client) {
      localStorage.removeItem("auth_token");
    }
  };

  // Initialize CSRF token for Laravel/Sanctum SPA
  const initCsrf = async () => {
    // Only initialize CSRF for Laravel backend
    if (!isLaravelBackend) {
      console.log("Skipping CSRF initialization - using Nuxt backend");
      return;
    }

    if (import.meta.client) {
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
        console.log("CSRF token initialized for Laravel backend");
      } catch (error) {
        console.error("CSRF initialization failed:", error);
        throw error;
      }
    }
  };

  const apiFetch = async (endpoint, options = {}) => {
    const token = getAuthToken();

    const headers = {
      "Content-Type": "application/json",
      Accept: "application/json",
      ...options.headers,
    };

    // Add Laravel-specific headers if using Laravel backend
    if (isLaravelBackend) {
      headers["X-Requested-With"] = "XMLHttpRequest";
    }

    if (token) {
      headers["Authorization"] = `Bearer ${token}`;
    }

    const fetchOptions = {
      ...options,
      headers,
    };

    // Include credentials for Laravel backend (CSRF cookies)
    if (isLaravelBackend) {
      fetchOptions.credentials = "include";
    }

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
