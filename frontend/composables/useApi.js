export const useApi = () => {
  const config = useRuntimeConfig();
  const apiUrl = config.public.apiUrl;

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

  // Initialize CSRF token for SPA
  const initCsrf = async () => {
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

    if (token) {
      headers["Authorization"] = `Bearer ${token}`;
    }

    const response = await fetch(`${apiUrl}${endpoint}`, {
      ...options,
      headers,
    });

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
  };
};
