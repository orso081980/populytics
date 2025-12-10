import { connectDB } from "~/server/utils/db";
import { Order, OrderItem } from "~/server/models/Order";
import { User } from "~/server/models/User";
import { Product } from "~/server/models/Product";
import { getUserFromToken } from "~/server/utils/auth";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    // Check authentication and admin status
    const user = await getUserFromToken(event);
    if (!user || !user.is_admin) {
      throw createError({
        statusCode: 403,
        message: "Unauthorized - Admin access required",
      });
    }

    const orderId = event.context.params.orderId;

    // Find order by order_id (string)
    const order = await Order.findOne({ order_id: orderId });

    if (!order) {
      throw createError({
        statusCode: 404,
        message: "Order not found",
      });
    }

    // Get user details
    const orderUser = await User.findOne({ id: order.user_id }).select("-password");

    // Get order items
    const orderItems = await OrderItem.find({ order_id: order.order_id });

    // Get product details for each item
    const itemsWithProducts = await Promise.all(
      orderItems.map(async (item) => {
        const product = await Product.findOne({ id: item.product_id });
        return {
          id: item._id,
          product_id: item.product_id,
          quantity: item.quantity,
          price_per_unit: item.price_per_unit,
          total_price: item.total_price,
          product: product
            ? {
                id: product.id,
                name: product.name,
                image_url: product.image_url,
              }
            : null,
        };
      })
    );

    return {
      id: order._id,
      order_id: order.order_id,
      user_id: order.user_id,
      total_amount: order.total_amount,
      status: order.status,
      created_at: order.createdAt,
      updated_at: order.updatedAt,
      user: orderUser
        ? {
            id: orderUser.id,
            name: orderUser.name,
            email: orderUser.email,
          }
        : null,
      items: itemsWithProducts,
    };
  } catch (error) {
    console.error("Admin order fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch order",
    });
  }
});
