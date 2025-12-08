<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $items = $request->input('items');
        $totalAmount = 0;

        // Validate stock for all items first
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            
            if (!$product) {
                return response()->json([
                    'message' => "Product {$item['product_id']} not found",
                ], 404);
            }

            if ($product->stock < $item['quantity']) {
                return response()->json([
                    'message' => "Insufficient stock for {$product->name}. Available: {$product->stock}, Requested: {$item['quantity']}",
                ], 400);
            }

            $totalAmount += $product->price * $item['quantity'];
        }

        // Create the order
        $order = Order::create([
            'user_id' => $request->user()->id,
            'total_amount' => $totalAmount,
            'status' => 'ACCEPTED',
        ]);

        // Create order items and update stock
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            $itemTotal = $product->price * $item['quantity'];

            $order->items()->create([
                'order_id' => $order->order_id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price_per_unit' => $product->price,
                'total_price' => $itemTotal,
            ]);

            // Update product stock
            $product->decrement('stock', $item['quantity']);
        }

        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order->load('items.product'),
        ], 201);
    }

    public function index(Request $request)
    {
        $orders = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function show(Request $request, $orderId)
    {
        $order = Order::with('items.product')->where('order_id', $orderId)->first();

        if (!$order) {
            return response()->json([
                'message' => 'Order not found',
            ], 404);
        }

        // Check if order belongs to authenticated user
        if ($order->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized to view this order',
            ], 403);
        }

        return response()->json($order);
    }
}
