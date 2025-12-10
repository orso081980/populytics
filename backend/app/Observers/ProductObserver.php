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
            
            foreach ($orderItems as $item) {
                $affectedOrders->put($item->order->id, $item->order);
            }

            Log::info("Affected orders: " . $affectedOrders->count());

            foreach ($affectedOrders as $order) {
                // Remove only the items for this product
                $order->items()->where('product_id', $product->id)->delete();

                // Reload remaining items
                $order->load('items');

                if ($order->items->count() === 0) {
                    // If no items remain, delete the entire order
                    Log::info("Deleting empty order {$order->order_id} after removing product {$product->id}");
                    $order->delete();
                } else {
                    // Recalculate total from remaining items
                    $newTotal = $order->items->sum(function ($item) {
                        return $item->price_per_unit * $item->quantity;
                    });
                    
                    $order->update(['total_amount' => $newTotal]);
                    Log::info("Updated order {$order->order_id} total from {$order->total_amount} to {$newTotal} after removing product {$product->id}");
                }
            }

            Log::info("Product {$product->id} deletion process completed");
        });
    }
}