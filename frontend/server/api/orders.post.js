import { connectDB } from "~/server/utils/db";
import { getUserFromToken } from "~/server/utils/auth";
import { Order, OrderItem } from "~/server/models/Order";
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

    const body = await readBody(event);
    const { items } = body;

    // Validation
    if (!items || !Array.isArray(items) || items.length === 0) {
      throw createError({
        statusCode: 400,
        message: "Order must contain at least one item",
      });
    }

    // Validate products and calculate total
    let totalAmount = 0;
    const validatedItems = [];

    for (const item of items) {
      // Handle both numeric id and ObjectId for product lookup
      let product = await Product.findOne({ id: item.product_id });
      if (!product) {
        product = await Product.findById(item.product_id);
      }

      if (!product) {
        throw createError({
          statusCode: 404,
          message: `Product ${item.product_id} not found`,
        });
      }

      if (product.stock < item.quantity) {
        throw createError({
          statusCode: 400,
          message: `Insufficient stock for ${product.name}. Available: ${product.stock}, Requested: ${item.quantity}`,
        });
      }

      const itemTotal = product.price * item.quantity;
      totalAmount += itemTotal;

      validatedItems.push({
        product_id: item.product_id,
        product,
        quantity: item.quantity,
        price_per_unit: product.price,
        total_price: itemTotal,
      });
    }

    // Generate unique order ID (match Laravel format)
    const orderId = `ORD-${Math.random().toString(36).substring(2, 12).toUpperCase()}`;

    // Create order
    const order = await Order.create({
      order_id: orderId,
      user_id: user.id || user._id, // Handle both numeric id and ObjectId
      total_amount: totalAmount,
      status: "ACCEPTED",
    });

    // Create order items and update stock
    const createdItems = [];
    for (const item of validatedItems) {
      const orderItem = await OrderItem.create({
        order_id: orderId,
        product_id: item.product_id,
        quantity: item.quantity,
        price_per_unit: item.price_per_unit,
        total_price: item.total_price,
      });

      // Update product stock (handle both id and _id)
      if (item.product.id) {
        await Product.updateOne({ id: item.product_id }, { $inc: { stock: -item.quantity } });
      } else {
        await Product.updateOne({ _id: item.product_id }, { $inc: { stock: -item.quantity } });
      }

      createdItems.push({
        id: orderItem._id,
        product_id: orderItem.product_id,
        quantity: orderItem.quantity,
        price_per_unit: orderItem.price_per_unit,
        total_price: orderItem.total_price,
        product: {
          id: item.product.id || item.product._id,
          name: item.product.name,
          image_url: item.product.image_url,
        },
      });
    }

    setHeader(event, "Content-Type", "application/json");

    return {
      message: "Order created successfully",
      order: {
        id: order._id,
        order_id: order.order_id,
        user_id: order.user_id,
        total_amount: order.total_amount,
        status: order.status,
        created_at: order.createdAt,
        updated_at: order.updatedAt,
        items: createdItems,
      },
    };
  } catch (error) {
    console.error("Order creation error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to create order",
    });
  }
});
