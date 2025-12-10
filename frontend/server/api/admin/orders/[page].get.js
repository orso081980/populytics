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

    const page = parseInt(event.context.params.page) || 1;
    const perPage = 9;
    const skip = (page - 1) * perPage;

    // Get orders with pagination
    const orders = await Order.find().sort({ createdAt: -1 }).skip(skip).limit(perPage);

    const total = await Order.countDocuments();

    // Fetch related data for each order
    const ordersWithDetails = await Promise.all(
      orders.map(async (order) => {
        const orderUser = await User.findOne({ id: order.user_id }).select("-password");
        const orderItems = await OrderItem.find({ order_id: order.order_id });

        // Fetch product details for each item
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
      })
    );

    setHeader(event, "Content-Type", "application/json");

    return {
      current_page: page,
      data: ordersWithDetails,
      first_page_url: `${getRequestURL(event).origin}/api/admin/orders?page=1`,
      from: skip + 1,
      last_page: Math.ceil(total / perPage),
      last_page_url: `${getRequestURL(event).origin}/api/admin/orders?page=${Math.ceil(total / perPage)}`,
      links: [],
      next_page_url: page < Math.ceil(total / perPage) ? `${getRequestURL(event).origin}/api/admin/orders?page=${page + 1}` : null,
      path: getRequestURL(event).pathname,
      per_page: perPage,
      prev_page_url: page > 1 ? `${getRequestURL(event).origin}/api/admin/orders?page=${page - 1}` : null,
      to: Math.min(skip + perPage, total),
      total: total,
    };
  } catch (error) {
    console.error("Admin orders fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch orders",
    });
  }
});
