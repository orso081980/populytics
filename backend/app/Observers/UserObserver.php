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
        // Get order IDs for logging before deletion
        $orderIds = $user->orders()->pluck('order_id')->toArray();
        
        // Bulk delete user's orders (OrderObserver will handle stock restoration)
        $user->orders()->delete();

        Log::info("Deleted " . count($orderIds) . " orders for user {$user->id}: " . implode(', ', $orderIds));
    }
}