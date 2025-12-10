<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Http\Requests\StoreOrderRequest;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        $items = $request->validated()['items'];
        
        // Validate stock and calculate total
        $totalAmount = 0;
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            
            if ($product->stock < $item['quantity']) {
                return response()->json([
                    'message' => "Insufficient stock for {$product->name}. Available: {$product->stock}, Requested: {$item['quantity']}",
                ], 400);
            }
            
            $totalAmount += $product->price * $item['quantity'];
        }

        // Create order with items
        $order = Order::create([
            'user_id' => $request->user()->id,
            'total_amount' => $totalAmount,
            'status' => 'ACCEPTED',
        ]);

        // Create order items and update stock
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            
            $order->items()->create([
                'order_id' => $order->order_id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price_per_unit' => $product->price,
                'total_price' => $product->price * $item['quantity'],
            ]);

            $product->decrement('stock', $item['quantity']);
        }

        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order->load('items.product'),
        ], 201);
    }

    public function index(Request $request, $page = null)
    {
        $page = $page ?? $request->query('page', 1);
        $orders = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(9, ['*'], 'page', $page);

        return response()->json($orders);
    }

    public function show(Request $request, $orderId)
    {
        $order = Order::with(['user', 'items.product'])->where('order_id', $orderId)->first();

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
