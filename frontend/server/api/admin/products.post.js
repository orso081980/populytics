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

    const body = await readBody(event);
    const { name, description, price, stock, image_url } = body;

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

    // Get the next sequential ID
    const lastProduct = await Product.findOne().sort({ id: -1 }).limit(1);
    const nextId = lastProduct && lastProduct.id ? lastProduct.id + 1 : 1;

    const product = await Product.create({
      id: nextId,
      name,
      description,
      price: parseFloat(price),
      stock: parseInt(stock),
      image_url: image_url || null,
    });

    return {
      message: "Product created successfully",
      product: {
        id: product.id,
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
    console.error("Admin product creation error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to create product",
    });
  }
});