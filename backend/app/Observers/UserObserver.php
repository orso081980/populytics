<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class UserObserver
{
    /**
     * Handle the User "deleting" event.
     * Delete all orders related to this user when user is deleted.
     */
    public function deleting(User $user): void
    {
        // Load user's orders with their items and products for stock restoration
        $orders = $user->orders()->with('items.product')->get();

        foreach ($orders as $order) {
            // The OrderObserver will handle stock restoration when order is deleted
            $order->delete();
            Log::info("Deleted order {$order->order_id} for user {$user->id}");
        }

        Log::info("Deleted all orders for user {$user->id}");
    }
}