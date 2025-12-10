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
    const body = await readBody(event);
    const { name, description, price, stock, image_url } = body;

    // Find product by numeric id or ObjectId
    let product = await Product.findOne({ id: id });
    if (!product) {
      product = await Product.findById(id);
    }

    if (!product) {
      throw createError({
        statusCode: 404,
        message: "Product not found",
      });
    }

    // Validation
    if (!name || !description || price === undefined || stock === undefined) {
      throw createError({
        statusCode: 400,
        message: "Name, description, price, and stock are required",
      });
    }

    if (price < 0 || stock < 0) {
      throw createError({
        statusCode: 400,
        message: "Price and stock must be non-negative",
      });
    }

    // Update product fields
    product.name = name;
    product.description = description;
    product.price = parseFloat(price);
    product.stock = parseInt(stock);
    product.image_url = image_url || null;

    await product.save();

    return {
      message: "Product updated successfully",
      product: {
        id: product.id || product._id,
        name: product.name,
        description: product.description,
        price: product.price,
        stock: product.stock,
        image_url: product.image_url,
        created_at: product.createdAt,
        updated_at: product.updatedAt,
      },
    };
  } catch (error) {
    console.error("Admin product update error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to update product",
    });
  }
});
