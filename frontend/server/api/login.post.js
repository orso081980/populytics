import bcrypt from "bcryptjs";
import { connectDB } from "~/server/utils/db";
import { User } from "~/server/models/User";
import { generateToken } from "~/server/utils/auth";

export default defineEventHandler(async (event) => {
  try {
    await connectDB();

    const body = await readBody(event);
    const { email, password } = body;

    // Validation
    if (!email || !password) {
      throw createError({
        statusCode: 400,
        message: "Email and password are required",
      });
    }

    // Find user
    const user = await User.findOne({ email });
    if (!user) {
      throw createError({
        statusCode: 401,
        message: "The provided credentials are incorrect",
      });
    }

    // Check password
    const isPasswordValid = await bcrypt.compare(password, user.password);
    if (!isPasswordValid) {
      throw createError({
        statusCode: 401,
        message: "The provided credentials are incorrect",
      });
    }

    // Generate token using id field if available, otherwise use _id
    const tokenUserId = user.id || user._id.toString();
    const token = generateToken(tokenUserId);

    setHeader(event, "Content-Type", "application/json");

    // Return user without password, ensuring we have an id field
    const userResponse = {
      id: user.id || user._id,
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
    console.error("Login error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Login failed",
    });
  }
});
