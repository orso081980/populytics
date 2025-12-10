import { connectDB } from "~/server/utils/db";
import { Product } from "~/server/models/Product";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    const id = parseInt(event.context.params.id);

    // Find product by the 'id' field (not _id)
    const product = await Product.findOne({ id: id });

    if (!product) {
      throw createError({
        statusCode: 404,
        message: "Product not found",
      });
    }

    setHeader(event, "Content-Type", "application/json");

    // Map MongoDB document to match Laravel response
    return {
      id: product.id || product._id,
      name: product.name,
      description: product.description,
      price: product.price,
      stock: product.stock,
      image_url: product.image_url,
      created_at: product.createdAt,
      updated_at: product.updatedAt,
    };
  } catch (error) {
    console.error("Product fetch error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to fetch product",
    });
  }
});
