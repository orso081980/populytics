import { connectDB } from "~/server/utils/db";
import { getUserFromToken } from "~/server/utils/auth";
import { Order, OrderItem } from "~/server/models/Order";
import { Product } from "~/server/models/Product";
import { User } from "~/server/models/User";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    const user = await getUserFromToken(event);

    if (!user || !user.is_admin) {
      throw createError({
        statusCode: 403,
        message: "Access denied. Admin privileges required.",
      });
    }

    const orderId = event.context.params.orderId;
    const body = await readBody(event);
    const { status } = body;

    // Validate status
    const validStatuses = ["ACCEPTED", "PROCESSING", "COMPLETED", "CANCELLED"];
    if (!status || !validStatuses.includes(status)) {
      throw createError({
        statusCode: 400,
        message: "Invalid status. Must be one of: " + validStatuses.join(", "),
      });
    }

    const order = await Order.findOne({ order_id: orderId });

    if (!order) {
      throw createError({
        statusCode: 404,
        message: "Order not found",
      });
    }

    const oldStatus = order.status;

    // Handle stock changes when status changes
    if (oldStatus !== "CANCELLED" && status === "CANCELLED") {
      // Restore stock for all items
      const orderItems = await OrderItem.find({ order_id: orderId });
      for (const item of orderItems) {
        await Product.updateOne(
          { id: item.product_id },
          { $inc: { stock: item.quantity } }
        );
      }
    }
    
    // If changing from cancelled to active, reduce stock
    if (oldStatus === "CANCELLED" && status !== "CANCELLED") {
      const orderItems = await OrderItem.find({ order_id: orderId });
      
      // Check stock availability first
      for (const item of orderItems) {
        const product = await Product.findOne({ id: item.product_id });
        if (!product || product.stock < item.quantity) {
          throw createError({
            statusCode: 400,
            message: `Insufficient stock for ${product ? product.name : 'unknown product'}`,
          });
        }
      }
      
      // If stock is sufficient for all items, update
      for (const item of orderItems) {
        await Product.updateOne(
          { id: item.product_id },
          { $inc: { stock: -item.quantity } }
        );
      }
    }

    order.status = status;
    await order.save();

    // Get updated order details
    const orderUser = await User.findOne({ id: order.user_id }).select("-password");
    const orderItems = await OrderItem.find({ order_id: order.order_id });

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

    setHeader(event, "Content-Type", "application/json");

    return {
      message: "Order updated successfully",
      order: {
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
      },
    };
  } catch (error) {
    console.error("Order update error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to update order",
    });
  }
});
