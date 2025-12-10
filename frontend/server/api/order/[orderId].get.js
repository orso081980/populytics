import { connectDB } from "~/server/utils/db";
import { getUserFromToken } from "~/server/utils/auth";
import { Order, OrderItem } from "~/server/models/Order";
import { User } from "~/server/models/User";
import { Product } from "~/server/models/Product";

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

    const orderId = event.context.params.orderId;

    setHeader(event, "Content-Type", "application/json");

    // Find order using numeric user_id
    const filter = user.is_admin ? { order_id: orderId } : { order_id: orderId, user_id: user.id };

    const order = await Order.findOne(filter);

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
        let product = null;
        try {
          // Try numeric id lookup
          product = await Product.findOne({ id: item.product_id });
        } catch (err) {
          console.log("Product lookup error:", err.message);
        }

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
    console.error("Order fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch order",
    });
  }
});
