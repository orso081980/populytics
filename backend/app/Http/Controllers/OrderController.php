<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use App\Http\Requests\StoreOrderRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        $items = $request->validated()['items'];
        
        // Extract product IDs for bulk lookup
        $productIds = collect($items)->pluck('product_id')->unique();
        
        // Use transaction to ensure data consistency and prevent duplicate orders
        return DB::transaction(function () use ($request, $items, $productIds) {
            // Bulk fetch products to avoid N+1 queries
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');
            
            // Validate stock and calculate total in single loop
            $totalAmount = 0;
            $orderItemsData = [];
            $stockUpdates = [];
            
            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                
                if (!$product) {
                    return response()->json([
                        'message' => "Product with ID {$item['product_id']} not found"
                    ], 422);
                }
                
                if ($product->stock < $item['quantity']) {
                    return response()->json([
                        'message' => 'Insufficient stock for some products',
                        'error' => "Insufficient stock for {$product->name}. Available: {$product->stock}, Requested: {$item['quantity']}"
                    ], 422);
                }
                
                $lineTotal = $product->price * $item['quantity'];
                $totalAmount += $lineTotal;
                
                // Prepare data for bulk insert
                $orderItemsData[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price_per_unit' => $product->price,
                    'total_price' => $lineTotal,
                ];
                
                // Prepare stock updates
                $stockUpdates[$item['product_id']] = ($stockUpdates[$item['product_id']] ?? 0) + $item['quantity'];
            }

            // Create order
            $order = Order::create([
                'user_id' => $request->user()->id,
                'total_amount' => $totalAmount,
                'status' => 'ACCEPTED',
            ]);

            // Add order_id to each item data
            foreach ($orderItemsData as &$itemData) {
                $itemData['order_id'] = $order->order_id;
                $itemData['created_at'] = now();
                $itemData['updated_at'] = now();
            }

            // Bulk insert order items
            OrderItem::insert($orderItemsData);

            // Bulk update product stock using single query per product
            foreach ($stockUpdates as $productId => $totalQuantity) {
                Product::where('id', $productId)->decrement('stock', $totalQuantity);
            }

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order->load('items.product'),
            ], 201);
        });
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
