<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Log;

class OrderObserver
{
    /**
     * Handle the Order "deleting" event.
     * Restores stock when an order is deleted.
     */
    public function deleting(Order $order): void
    {
        // Only restore stock if order wasn't cancelled
        if ($order->status !== 'CANCELLED') {
            // Load items with products to restore stock
            $order->load('items.product');
            
            // Group items by product to handle bulk stock updates
            $stockUpdates = $order->items->groupBy('product_id')->map(function ($items) {
                return $items->sum('quantity');
            });
            
            // Bulk update stock for each product
            foreach ($stockUpdates as $productId => $quantity) {
                Product::where('id', $productId)->increment('stock', $quantity);
                Log::info("Restored {$quantity} units to product {$productId}");
            }
            
            Log::info("Stock restored for order {$order->order_id}");
        }
    }
}