import { connectDB } from "~/server/utils/db";
import { getUserFromToken } from "~/server/utils/auth";
import { Order, OrderItem } from "~/server/models/Order";
import { Product } from "~/server/models/Product";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    const user = await getUserFromToken(event);
    console.log("User from token:", user ? { id: user.id, email: user.email, is_admin: user.is_admin } : "null");

    if (!user) {
      console.log("No user found from token");
      throw createError({
        statusCode: 401,
        message: "Unauthenticated",
      });
    }

    if (!user.is_admin) {
      console.log("User is not admin:", user.email);
      throw createError({
        statusCode: 403,
        message: "Access denied. Admin privileges required.",
      });
    }

    const orderId = event.context.params.orderId;
    console.log("Attempting to delete order:", orderId);

    const order = await Order.findOne({ order_id: orderId });

    if (!order) {
      console.log("Order not found:", orderId);
      throw createError({
        statusCode: 404,
        message: "Order not found",
      });
    }

    console.log("Found order:", order.order_id, "Status:", order.status);

    // If order is not cancelled, restore stock before deletion
    if (order.status !== "CANCELLED") {
      const orderItems = await OrderItem.find({ order_id: orderId });
      console.log("Restoring stock for", orderItems.length, "items");

      for (const item of orderItems) {
        try {
          const result = await Product.updateOne({ id: item.product_id }, { $inc: { stock: item.quantity } });
          console.log("Stock updated for product", item.product_id, "quantity:", item.quantity, "result:", result);
        } catch (stockError) {
          console.error("Stock restoration error for product", item.product_id, ":", stockError);
        }
      }
    }

    // Delete order items first
    const deletedItems = await OrderItem.deleteMany({ order_id: orderId });
    console.log("Deleted", deletedItems.deletedCount, "order items");

    // Delete the order
    const deletedOrder = await Order.deleteOne({ order_id: orderId });
    console.log("Deleted order:", deletedOrder);

    setHeader(event, "Content-Type", "application/json");

    return {
      message: "Order deleted successfully and stock restored",
    };
  } catch (error) {
    console.error("Order deletion error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to delete order",
    });
  }
});
