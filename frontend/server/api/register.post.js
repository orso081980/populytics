import bcrypt from "bcryptjs";
import { connectDB } from "~/server/utils/db";
import { User } from "~/server/models/User";
import { generateToken } from "~/server/utils/auth";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    const body = await readBody(event);
    const { name, email, password, password_confirmation } = body;

    // Validation
    if (!name || !email || !password || !password_confirmation) {
      throw createError({
        statusCode: 400,
        message: "All fields are required",
      });
    }

    if (password.length < 8) {
      throw createError({
        statusCode: 400,
        message: "Password must be at least 8 characters",
      });
    }

    if (password !== password_confirmation) {
      throw createError({
        statusCode: 400,
        message: "Passwords do not match",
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
      is_admin: false,
    });

    // Generate token
    const token = generateToken(user.id);

    setHeader(event, "Content-Type", "application/json");

    // Return user without password
    const userResponse = {
      id: user.id,
      name: user.name,
      email: user.email,
      is_admin: user.is_admin,
      created_at: user.createdAt,
      updated_at: user.updatedAt,
    };

    return {
      user: userResponse,
      token,
    };
  } catch (error) {
    console.error("Register error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Registration failed",
    });
  }
});
