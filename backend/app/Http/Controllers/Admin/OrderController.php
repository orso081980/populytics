<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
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
            // Restore stock for all items using bulk updates
            $stockUpdates = $order->items->groupBy('product_id')->map(function ($items) {
                return $items->sum('quantity');
            });
            
            foreach ($stockUpdates as $productId => $quantity) {
                Product::where('id', $productId)->increment('stock', $quantity);
            }
        }
        
        // If changing from cancelled to active, reduce stock
        if ($oldStatus === 'CANCELLED' && $validated['status'] !== 'CANCELLED') {
            // Check stock availability for all items at once
            $productIds = $order->items->pluck('product_id')->unique();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');
            
            // Validate stock availability
            foreach ($order->items as $item) {
                $product = $products->get($item->product_id);
                if (!$product || $product->stock < $item->quantity) {
                    $productName = $product ? $product->name : 'unknown product';
                    return response()->json([
                        'message' => "Insufficient stock for {$productName}"
                    ], 400);
                }
            }
            
            // If stock is sufficient for all items, update using bulk operations
            $stockUpdates = $order->items->groupBy('product_id')->map(function ($items) {
                return $items->sum('quantity');
            });
            
            foreach ($stockUpdates as $productId => $quantity) {
                Product::where('id', $productId)->decrement('stock', $quantity);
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
            $order = Order::findOrFail($orderId);
        } else {
            $order = Order::where('order_id', $orderId)->firstOrFail();
        }
        
        // Stock restoration is handled automatically by Order model's deleting event
        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully and stock restored'
        ]);
    }
}
