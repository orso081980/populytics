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

    const id = parseInt(event.context.params.id);

    const product = await Product.findOne({ id: id });

    if (!product) {
      throw createError({
        statusCode: 404,
        message: "Product not found",
      });
    }

    return {
      id: product.id,
      name: product.name,
      description: product.description,
      price: product.price,
      stock: product.stock,
      image_url: product.image_url,
      created_at: product.createdAt,
      updated_at: product.updatedAt,
    };
  } catch (error) {
    console.error("Admin product fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch product",
    });
  }
});
