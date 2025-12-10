import { connectDB } from "~/server/utils/db";
import { User } from "~/server/models/User";
import { Order, OrderItem } from "~/server/models/Order";
import { Product } from "~/server/models/Product";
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
    let user = await User.findOne({ id: id });
    if (!user) {
      user = await User.findById(id);
    }

    if (!user) {
      throw createError({
        statusCode: 404,
        message: "User not found",
      });
    }

    // Prevent deleting yourself
    const currentUserId = currentUser.id || currentUser._id.toString();
    const targetUserId = user.id || user._id.toString();

    if (currentUserId === targetUserId) {
      throw createError({
        statusCode: 403,
        message: "You cannot delete your own account",
      });
    }

    // Prevent deleting the main admin user
    if (user.email === "marco@tech-paw.com" || user.id === 1) {
      throw createError({
        statusCode: 403,
        message: "Cannot delete the main admin account",
      });
    }

    // Before deleting user, restore stock for all their orders that aren't cancelled
    const userOrders = await Order.find({ user_id: user.id || user._id });
    for (const order of userOrders) {
      if (order.status !== "CANCELLED") {
        const orderItems = await OrderItem.find({ order_id: order.order_id });
        for (const item of orderItems) {
          try {
            await Product.updateOne({ id: item.product_id }, { $inc: { stock: item.quantity } });
          } catch (err) {
            console.log("Stock restoration error:", err.message);
          }
        }
      }
    }

    // Delete all user's orders and order items
    for (const order of userOrders) {
      await OrderItem.deleteMany({ order_id: order.order_id });
      await Order.deleteOne({ order_id: order.order_id });
    }

    // Delete the user
    if (user.id) {
      await User.deleteOne({ id: user.id });
    } else {
      await User.deleteOne({ _id: user._id });
    }

    return {
      message: "User deleted successfully, stock restored for their orders",
    };
  } catch (error) {
    console.error("Admin user deletion error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to delete user",
    });
  }
});
