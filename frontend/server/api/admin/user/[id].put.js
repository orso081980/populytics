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

    const id = parseInt(event.context.params.id);
    const body = await readBody(event);
    const { name, email, password, is_admin } = body;

    // Find user by numeric id or ObjectId
    let user = await User.findOne({ id: id });
    if (!user) {
      user = await User.findById(id);
    }

    if (!user) {
      throw createError({
        statusCode: 404,
        message: "User not found",
      });
    }

    // Validation
    if (!name || !email) {
      throw createError({
        statusCode: 400,
        message: "Name and email are required",
      });
    }

    if (password && password.length < 8) {
      throw createError({
        statusCode: 400,
        message: "Password must be at least 8 characters",
      });
    }

    // Check if email is already used by another user
    const emailQuery = { email, _id: { $ne: user._id } };
    const existingUser = await User.findOne(emailQuery);
    if (existingUser) {
      throw createError({
        statusCode: 400,
        message: "Email already in use by another user",
      });
    }

    // Update user fields
    user.name = name;
    user.email = email;
    user.is_admin = Boolean(is_admin);

    // Update password if provided
    if (password) {
      user.password = await bcrypt.hash(password, 12);
    }

    await user.save();

    return {
      message: "User updated successfully",
      user: {
        id: user.id || user._id,
        name: user.name,
        email: user.email,
        is_admin: user.is_admin,
        created_at: user.createdAt,
        updated_at: user.updatedAt,
      },
    };
  } catch (error) {
    console.error("Admin user update error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to update user",
    });
  }
});
