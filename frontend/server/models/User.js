import mongoose from "mongoose";

const userSchema = new mongoose.Schema(
  {
    id: {
      type: Number,
      unique: true,
    },
    name: {
      type: String,
      required: true,
    },
    email: {
      type: String,
      required: true,
      unique: true,
      lowercase: true,
    },
    password: {
      type: String,
      required: true,
    },
    is_admin: {
      type: Boolean,
      default: false,
    },
  },
  {
    timestamps: true,
    collection: "users",
    toJSON: {
      transform: function (doc, ret) {
        // If id field doesn't exist, use the numeric id from _id or a derived value
        if (!ret.id) {
          ret.id = ret._id ? parseInt(ret._id.toString().slice(-8), 16) % 1000000 : 1;
        }
        return ret;
      },
    },
  }
);

export const User = mongoose.models.User || mongoose.model("User", userSchema);
