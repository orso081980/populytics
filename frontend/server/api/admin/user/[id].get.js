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

    const id = parseInt(event.context.params.id);

    // Find user by numeric id or ObjectId
    let user = await User.findOne({ id: id }).select("-password");
    if (!user) {
      user = await User.findById(id).select("-password");
    }

    if (!user) {
      throw createError({
        statusCode: 404,
        message: "User not found",
      });
    }

    // Get order count
    const userIdQuery = { $or: [{ user_id: user.id }, { user_id: user._id }] };
    const ordersCount = await Order.countDocuments(userIdQuery);

    return {
      id: user.id || user._id,
      name: user.name,
      email: user.email,
      is_admin: user.is_admin,
      created_at: user.createdAt,
      updated_at: user.updatedAt,
      orders_count: ordersCount,
    };
  } catch (error) {
    console.error("Admin user fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch user",
    });
  }
});
