<?php

namespace App\Observers;

use App\Models\Order;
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
            
            foreach ($order->items as $item) {
                if ($item->product) {
                    $item->product->increment('stock', $item->quantity);
                    Log::info("Restored {$item->quantity} units to product {$item->product->id}");
                }
            }
            
            Log::info("Stock restored for order {$order->order_id}");
        }
    }
}