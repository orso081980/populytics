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

    const page = parseInt(event.context.params.page) || 1;
    const perPage = 9;
    const skip = (page - 1) * perPage;

    // Fetch orders for the authenticated user (handle both ObjectId and numeric user_id)
    const userIdQuery = { $or: [{ user_id: user.id }, { user_id: user._id }] };

    const total = await Order.countDocuments(userIdQuery);
    const orders = await Order.find(userIdQuery).sort({ createdAt: -1 }).skip(skip).limit(perPage);

    // Fetch items for each order
    const ordersWithItems = await Promise.all(
      orders.map(async (order) => {
        const orderItems = await OrderItem.find({ order_id: order.order_id });

        // Fetch product details for each item
        const itemsWithProducts = await Promise.all(
          orderItems.map(async (item) => {
            // Handle both numeric and ObjectId product_id
            let product = null;
            try {
              // First try numeric id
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
                    id: product.id || product._id,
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
          items: itemsWithProducts,
        };
      })
    );

    setHeader(event, "Content-Type", "application/json");

    return {
      current_page: page,
      data: ordersWithItems,
      first_page_url: `${event.node.req.url.split("?")[0]}?page=1`,
      from: skip + 1,
      last_page: Math.ceil(total / perPage),
      last_page_url: `${event.node.req.url.split("?")[0]}?page=${Math.ceil(total / perPage)}`,
      links: [],
      next_page_url: page < Math.ceil(total / perPage) ? `${event.node.req.url.split("?")[0]}?page=${page + 1}` : null,
      path: event.node.req.url.split("?")[0],
      per_page: perPage,
      prev_page_url: page > 1 ? `${event.node.req.url.split("?")[0]}?page=${page - 1}` : null,
      to: skip + ordersWithItems.length,
      total: total,
    };
  } catch (error) {
    console.error("Orders fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch orders",
    });
  }
});
