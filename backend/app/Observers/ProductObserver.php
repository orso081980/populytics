<?php

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProductObserver
{
    /**
     * Handle the Product "deleting" event.
     * Update orders when a product is deleted - remove items and recalculate totals.
     */
    public function deleting(Product $product): void
    {
        DB::transaction(function () use ($product) {
            // Find all order items for this product
            $orderItems = $product->orderItems()->with('order')->get();
            
            Log::info("Deleting product {$product->id}. Affected order items: " . $orderItems->count());

            // Group items by order to process each order once
            $affectedOrders = collect();
            // Get unique order IDs more efficiently using pluck
            $affectedOrderIds = $orderItems->pluck('order.id')->unique();
            Log::info("Affected orders: " . $affectedOrderIds->count());

            // Bulk delete order items for this product
            DB::table('order_items')->where('product_id', $product->id)->delete();

            // Process each affected order
            $ordersToDelete = [];
            $ordersToUpdate = [];

            foreach ($affectedOrderIds as $orderId) {
                $remainingItemsCount = DB::table('order_items')
                    ->where('order_id', DB::table('orders')->where('id', $orderId)->value('order_id'))
                    ->count();

                if ($remainingItemsCount === 0) {
                    $ordersToDelete[] = $orderId;
                } else {
                    // Calculate new total using database aggregation
                    $orderIdValue = DB::table('orders')->where('id', $orderId)->value('order_id');
                    $newTotal = DB::table('order_items')
                        ->where('order_id', $orderIdValue)
                        ->selectRaw('SUM(price_per_unit * quantity) as total')
                        ->value('total');
                    
                    $ordersToUpdate[$orderId] = $newTotal;
                }
            }

            // Bulk delete empty orders
            if (!empty($ordersToDelete)) {
                DB::table('orders')->whereIn('id', $ordersToDelete)->delete();
                Log::info("Deleted " . count($ordersToDelete) . " empty orders after removing product {$product->id}");
            }

            // Bulk update order totals
            foreach ($ordersToUpdate as $orderId => $newTotal) {
                DB::table('orders')->where('id', $orderId)->update(['total_amount' => $newTotal]);
                Log::info("Updated order {$orderId} total to {$newTotal} after removing product {$product->id}");
            }

            Log::info("Product {$product->id} deletion process completed");
        });
    }
}