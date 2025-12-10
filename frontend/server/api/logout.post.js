export default defineEventHandler(async (event) => {
  // For JWT token-based auth, logout is client-side (just remove token)
  // This endpoint exists for API compatibility with Laravel
  setHeader(event, "Content-Type", "application/json");

  return {
    message: "Logged out successfully",
  };
});
