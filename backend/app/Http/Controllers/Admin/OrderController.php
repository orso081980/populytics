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
    public function index()
    {
        $orders = Order::with(['user', 'product'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    /**
     * Display the specified order.
     */
    public function show(string $id)
    {
        $order = Order::with(['user', 'product'])->findOrFail($id);

        return response()->json($order);
    }

    /**
     * Update the specified order in storage.
     */
    public function update(Request $request, string $id)
    {
        $order = Order::findOrFail($id);
        $oldStatus = $order->status;
        $oldQuantity = $order->quantity;

        $validated = $request->validate([
            'status' => 'required|in:pending,processing,completed,cancelled',
            'quantity' => 'required|integer|min:1',
        ]);

        // Handle stock changes when status or quantity changes
        $product = $order->product;
        
        // If changing to cancelled, restore stock
        if ($oldStatus !== 'cancelled' && $validated['status'] === 'cancelled') {
            $product->increment('stock', $oldQuantity);
        }
        
        // If changing from cancelled to active, reduce stock
        if ($oldStatus === 'cancelled' && $validated['status'] !== 'cancelled') {
            if ($product->stock < $validated['quantity']) {
                return response()->json([
                    'message' => 'Insufficient stock available'
                ], 400);
            }
            $product->decrement('stock', $validated['quantity']);
        }
        
        // If quantity changed (and order is not cancelled)
        if ($validated['status'] !== 'cancelled' && $oldQuantity !== $validated['quantity']) {
            $stockDiff = $validated['quantity'] - $oldQuantity;
            if ($stockDiff > 0) {
                // More items ordered, check stock
                if ($product->stock < $stockDiff) {
                    return response()->json([
                        'message' => 'Insufficient stock available'
                    ], 400);
                }
                $product->decrement('stock', $stockDiff);
            } else {
                // Less items ordered, restore stock
                $product->increment('stock', abs($stockDiff));
            }
        }

        $order->update($validated);

        return response()->json([
            'message' => 'Order updated successfully',
            'order' => $order->load(['user', 'product'])
        ]);
    }

    /**
     * Remove the specified order from storage.
     */
    public function destroy(string $id)
    {
        $order = Order::findOrFail($id);
        
        // Restore stock if order wasn't already cancelled
        if ($order->status !== 'cancelled') {
            $order->product->increment('stock', $order->quantity);
        }
        
        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully'
        ]);
    }
}
