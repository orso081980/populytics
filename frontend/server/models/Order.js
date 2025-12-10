import mongoose from "mongoose";

const orderItemSchema = new mongoose.Schema(
  {
    order_id: {
      type: String,
      required: true,
    },
    product_id: {
      type: mongoose.Schema.Types.Mixed, // Allow both Number and ObjectId
      required: true,
    },
    quantity: {
      type: Number,
      required: true,
    },
    price_per_unit: {
      type: Number,
      required: true,
    },
    total_price: {
      type: Number,
      required: true,
    },
  },
  {
    timestamps: true,
    collection: "order_items",
  }
);

const orderSchema = new mongoose.Schema(
  {
    order_id: {
      type: String,
      required: true,
      unique: true,
    },
    user_id: {
      type: mongoose.Schema.Types.Mixed, // Allow both Number and ObjectId
      required: true,
    },
    total_amount: {
      type: Number,
      required: true,
    },
    status: {
      type: String,
      enum: ["ACCEPTED", "PROCESSING", "COMPLETED", "CANCELLED"],
      default: "ACCEPTED",
    },
  },
  {
    timestamps: true,
    collection: "orders",
  }
);

export const OrderItem = mongoose.models.OrderItem || mongoose.model("OrderItem", orderItemSchema);
export const Order = mongoose.models.Order || mongoose.model("Order", orderSchema);
