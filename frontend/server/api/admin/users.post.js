import bcrypt from "bcryptjs";
import { connectDB } from "~/server/utils/db";
import { User } from "~/server/models/User";
import { getUserFromToken } from "~/server/utils/auth";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    // Check authentication and admin status
    const currentUser = await getUserFromToken(event);
    if (!currentUser || !currentUser.is_admin) {
      throw createError({
        statusCode: 403,
        message: "Unauthorized - Admin access required",
      });
    }

    const body = await readBody(event);
    const { name, email, password, is_admin } = body;

    // Validation
    if (!name || !email || !password) {
      throw createError({
        statusCode: 400,
        message: "Name, email, and password are required",
      });
    }

    if (password.length < 8) {
      throw createError({
        statusCode: 400,
        message: "Password must be at least 8 characters",
      });
    }

    // Check if user exists
    const existingUser = await User.findOne({ email });
    if (existingUser) {
      throw createError({
        statusCode: 400,
        message: "Email already registered",
      });
    }

    // Hash password
    const hashedPassword = await bcrypt.hash(password, 12);

    // Get the next sequential ID
    const lastUser = await User.findOne().sort({ id: -1 }).limit(1);
    const nextId = lastUser && lastUser.id ? lastUser.id + 1 : 1;

    // Create user
    const user = await User.create({
      id: nextId,
      name,
      email,
      password: hashedPassword,
      is_admin: Boolean(is_admin),
    });

    return {
      message: "User created successfully",
      user: {
        id: user.id,
        name: user.name,
        email: user.email,
        is_admin: user.is_admin,
        created_at: user.createdAt,
        updated_at: user.updatedAt,
      },
    };
  } catch (error) {
    console.error("Admin user creation error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to create user",
    });
  }
});
