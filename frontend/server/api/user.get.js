import { connectDB } from "~/server/utils/db";
import { getUserFromToken } from "~/server/utils/auth";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    const user = await getUserFromToken(event);

    if (!user) {
      throw createError({
        statusCode: 401,
        message: "Unauthenticated",
      });
    }

    setHeader(event, "Content-Type", "application/json");

    return {
      id: user.id || user._id,
      name: user.name,
      email: user.email,
      is_admin: user.is_admin,
      created_at: user.createdAt,
      updated_at: user.updatedAt,
    };
  } catch (error) {
    console.error("User fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch user",
    });
  }
});
