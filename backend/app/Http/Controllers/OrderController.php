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
        $validated = $request->validated();
        
        $product = Product::find($validated['product_id']);
        
        if (!$product) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        if ($product->stock < $validated['quantity']) {
            return response()->json([
                'message' => 'Insufficient stock available',
            ], 400);
        }

        // Calculate total amount
        $totalAmount = $validated['quantity'] * $validated['price_per_unit'];

        $order = Order::create([
            'user_id' => $request->user()->id,
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'price_per_unit' => $validated['price_per_unit'],
            'total_amount' => $totalAmount,
            'status' => 'ACCEPTED',
        ]);

        // Update product stock
        $product->decrement('stock', $validated['quantity']);

        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order->load('product'),
        ], 201);
    }

    public function index(Request $request)
    {
        $orders = Order::with('product')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function show(Request $request, $id)
    {
        $order = Order::with('product')->find($id);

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
