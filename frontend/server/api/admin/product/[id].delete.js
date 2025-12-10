import { connectDB } from "~/server/utils/db";
import { Product } from "~/server/models/Product";
import { Order, OrderItem } from "~/server/models/Order";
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

    // Find and handle orders containing this product
    const productId = product.id || product._id;
    console.log("Cleaning up orders for deleted product:", productId, "type:", typeof productId);

    // Find all order items that reference this product (check both numeric and string)
    const affectedOrderItems = await OrderItem.find({
      $or: [{ product_id: productId }, { product_id: String(productId) }, { product_id: parseInt(productId) }],
    });
    console.log("Found", affectedOrderItems.length, "order items to clean up");

    // Group order items by order_id to recalculate totals
    const affectedOrderIds = [...new Set(affectedOrderItems.map((item) => item.order_id))];
    console.log("Affected order IDs:", affectedOrderIds);

    for (const orderId of affectedOrderIds) {
      console.log(`Processing order: ${orderId}`);

      // Get all items for this order BEFORE deletion
      const allOrderItems = await OrderItem.find({ order_id: orderId });
      console.log(`Order ${orderId} has ${allOrderItems.length} total items before deletion`);

      // Remove the items for the deleted product
      const deleteResult = await OrderItem.deleteMany({
        order_id: orderId,
        $or: [{ product_id: productId }, { product_id: String(productId) }, { product_id: parseInt(productId) }],
      });
      console.log(`Deleted ${deleteResult.deletedCount} items from order ${orderId}`);

      // Check remaining items after deletion
      const remainingItems = await OrderItem.find({ order_id: orderId });
      console.log(`Order ${orderId} now has ${remainingItems.length} remaining items after deletion`);

      if (remainingItems.length === 0) {
        // If no items left, delete the entire order and any remaining items
        console.log("Order is now empty, deleting order:", orderId);
        const orderDeleteResult = await Order.deleteOne({ order_id: orderId });
        const itemsDeleteResult = await OrderItem.deleteMany({ order_id: orderId });
        console.log("Order deletion result:", orderDeleteResult, "Items cleanup:", itemsDeleteResult);
      } else {
        // Calculate new total from remaining items
        const newTotal = remainingItems.reduce((sum, item) => {
          console.log(`Item: ${item.product_id}, quantity: ${item.quantity}, price: ${item.price_per_unit}`);
          return sum + item.price_per_unit * item.quantity;
        }, 0);
        console.log("Updating order total:", orderId, "New total:", newTotal.toFixed(2));
        const updateResult = await Order.updateOne({ order_id: orderId }, { total_amount: parseFloat(newTotal.toFixed(2)) });
        console.log("Order update result:", updateResult);
      }
    }

    // Delete the product
    if (product.id) {
      await Product.deleteOne({ id: product.id });
    } else {
      await Product.deleteOne({ _id: product._id });
    }

    return {
      message: `Product deleted successfully. Updated ${affectedOrderIds.length} orders.`,
    };
  } catch (error) {
    console.error("Admin product deletion error:", error);

    if (error.statusCode) {
      throw error;
    }

    throw createError({
      statusCode: 500,
      message: error.message || "Failed to delete product",
    });
  }
});
