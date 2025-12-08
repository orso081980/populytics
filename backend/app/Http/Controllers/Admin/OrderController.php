<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of all orders.
     */
    public function index($page = null)
    {
        $page = $page ?? request()->query('page', 1);
        $orders = Order::with(['user', 'items.product'])
            ->orderBy('created_at', 'desc')
            ->paginate(9, ['*'], 'page', $page);

        return response()->json($orders);
    }

    /**
     * Display the specified order.
     */
    public function show(string $orderId)
    {
        // Check if it's a numeric ID or order_id string
        if (is_numeric($orderId)) {
            $order = Order::with(['user', 'items.product'])->findOrFail($orderId);
        } else {
            $order = Order::with(['user', 'items.product'])->where('order_id', $orderId)->firstOrFail();
        }

        return response()->json($order);
    }

    /**
     * Update the specified order in storage.
     */
    public function update(Request $request, string $orderId)
    {
        // Check if it's a numeric ID or order_id string
        if (is_numeric($orderId)) {
            $order = Order::with('items.product')->findOrFail($orderId);
        } else {
            $order = Order::with('items.product')->where('order_id', $orderId)->firstOrFail();
        }
        
        $oldStatus = $order->status;

        $validated = $request->validate([
            'status' => 'required|in:ACCEPTED,PROCESSING,COMPLETED,CANCELLED',
        ]);

        // Handle stock changes when status changes
        if ($oldStatus !== 'CANCELLED' && $validated['status'] === 'CANCELLED') {
            // Restore stock for all items
            foreach ($order->items as $item) {
                $item->product->increment('stock', $item->quantity);
            }
        }
        
        // If changing from cancelled to active, reduce stock
        if ($oldStatus === 'CANCELLED' && $validated['status'] !== 'CANCELLED') {
            foreach ($order->items as $item) {
                if ($item->product->stock < $item->quantity) {
                    return response()->json([
                        'message' => "Insufficient stock for {$item->product->name}"
                    ], 400);
                }
            }
            
            // If stock is sufficient for all items, update
            foreach ($order->items as $item) {
                $item->product->decrement('stock', $item->quantity);
            }
        }

        $order->update(['status' => $validated['status']]);

        return response()->json([
            'message' => 'Order updated successfully',
            'order' => $order->load(['user', 'items.product'])
        ]);
    }

    /**
     * Remove the specified order from storage.
     */
    public function destroy(string $orderId)
    {
        // Check if it's a numeric ID or order_id string
        if (is_numeric($orderId)) {
            $order = Order::with('items.product')->findOrFail($orderId);
        } else {
            $order = Order::with('items.product')->where('order_id', $orderId)->firstOrFail();
        }
        
        // Restore stock for all items if order wasn't already cancelled
        if ($order->status !== 'CANCELLED') {
            foreach ($order->items as $item) {
                $item->product->increment('stock', $item->quantity);
            }
        }
        
        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully'
        ]);
    }
}
