import { connectDB } from "~/server/utils/db";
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

    const products = await Product.find().sort({ name: 1 }).skip(skip).limit(perPage);
    const total = await Product.countDocuments();

    // Map MongoDB documents to include 'id' field
    const mappedProducts = products.map((product) => ({
      id: product.id || product._id,
      name: product.name,
      description: product.description,
      price: product.price,
      stock: product.stock,
      image_url: product.image_url,
      created_at: product.createdAt,
      updated_at: product.updatedAt,
    }));

    return {
      data: mappedProducts,
      current_page: page,
      per_page: perPage,
      total: total,
      last_page: Math.ceil(total / perPage),
      from: skip + 1,
      to: Math.min(skip + perPage, total),
    };
  } catch (error) {
    console.error("Admin products fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch products",
    });
  }
});
