import jwt from "jsonwebtoken";

export function generateToken(userId) {
  const config = useRuntimeConfig();
  const secret = config.jwtSecret || "your-super-secret-jwt-key-change-this-in-production";

  return jwt.sign({ userId }, secret, { expiresIn: "7d" });
}

export function verifyToken(token) {
  const config = useRuntimeConfig();
  const secret = config.jwtSecret || "your-super-secret-jwt-key-change-this-in-production";

  try {
    return jwt.verify(token, secret);
  } catch (error) {
    return null;
  }
}

export async function getUserFromToken(event) {
  const authHeader = getHeader(event, "authorization");

  if (!authHeader || !authHeader.startsWith("Bearer ")) {
    return null;
  }

  const token = authHeader.substring(7);
  const decoded = verifyToken(token);

  if (!decoded) {
    return null;
  }

  const { User } = await import("../models/User.js");
  // First try to find by numeric id, then by ObjectId
  let user = await User.findOne({ id: decoded.userId }).select("-password");

  if (!user) {
    user = await User.findById(decoded.userId).select("-password");
  }

  return user;
}
