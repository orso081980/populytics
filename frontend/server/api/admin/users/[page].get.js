import { connectDB } from "~/server/utils/db";
import { User } from "~/server/models/User";
import { Order } from "~/server/models/Order";
import { getUserFromToken } from "~/server/utils/auth";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    // Check authentication and admin status
    const currentUser = await getUserFromToken(event);
    if (!currentUser || !currentUser.is_admin) {
      throw createError({
        statusCode: 403,
        message: "Unauthorized - Admin access required",
      });
    }

    const page = parseInt(event.context.params.page) || 1;
    const perPage = 9;
    const skip = (page - 1) * perPage;

    const users = await User.find().select("-password").sort({ createdAt: -1 }).skip(skip).limit(perPage);
    const total = await User.countDocuments();

    // Get order counts for each user
    const usersWithCounts = await Promise.all(
      users.map(async (user) => {
        const ordersCount = await Order.countDocuments({ user_id: user.id });
        return {
          id: user.id,
          name: user.name,
          email: user.email,
          is_admin: user.is_admin,
          created_at: user.createdAt,
          updated_at: user.updatedAt,
          orders_count: ordersCount,
        };
      })
    );

    return {
      data: usersWithCounts,
      current_page: page,
      per_page: perPage,
      total: total,
      last_page: Math.ceil(total / perPage),
      from: skip + 1,
      to: Math.min(skip + perPage, total),
    };
  } catch (error) {
    console.error("Admin users fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch users",
    });
  }
});
