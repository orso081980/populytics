import mongoose from "mongoose";

const productSchema = new mongoose.Schema(
  {
    id: {
      type: Number,
      unique: true,
    },
    name: {
      type: String,
      required: true,
    },
    description: {
      type: String,
      required: true,
    },
    price: {
      type: Number,
      required: true,
    },
    stock: {
      type: Number,
      required: true,
      default: 0,
    },
    image_url: {
      type: String,
      default: null,
    },
  },
  {
    timestamps: true,
    collection: "products",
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

export const Product = mongoose.models.Product || mongoose.model("Product", productSchema);
