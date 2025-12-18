<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CartController extends Controller
{
    /**
     * Get the authenticated user's cart
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $cart = Cache::get("cart_{$user->id}", ['items' => []]);
        
        return response()->json($cart);
    }

    /**
     * Update the entire cart
     */
    public function update(Request $request)
    {
        $user = $request->user();
        $items = $request->input('items', []);
        
        // Store cart for 30 days
        Cache::put("cart_{$user->id}", ['items' => $items], now()->addDays(30));
        
        return response()->json(['success' => true, 'items' => $items]);
    }

    /**
     * Sync guest cart on login
     */
    public function sync(Request $request)
    {
        $user = $request->user();
        $guestItems = $request->input('guest_items', []);
        
        // Get existing cart
        $existingCart = Cache::get("cart_{$user->id}", ['items' => []]);
        $existingItems = $existingCart['items'] ?? [];
        
        // Merge logic: add guest items, update quantities for duplicates
        $mergedItems = $existingItems;
        
        foreach ($guestItems as $guestItem) {
            $productId = $guestItem['product']['id'] ?? null;
            if (!$productId) continue;
            
            // Find if product already exists in user's cart
            $existingIndex = null;
            foreach ($mergedItems as $index => $item) {
                if (isset($item['product']['id']) && $item['product']['id'] === $productId) {
                    $existingIndex = $index;
                    break;
                }
            }
            
            if ($existingIndex !== null) {
                // Update quantity (don't exceed stock)
                $newQuantity = $mergedItems[$existingIndex]['quantity'] + ($guestItem['quantity'] ?? 1);
                $stock = $guestItem['product']['stock'] ?? PHP_INT_MAX;
                $mergedItems[$existingIndex]['quantity'] = min($newQuantity, $stock);
            } else {
                // Add new item
                $mergedItems[] = $guestItem;
            }
        }
        
        // Save merged cart
        Cache::put("cart_{$user->id}", ['items' => $mergedItems], now()->addDays(30));
        
        return response()->json(['items' => $mergedItems]);
    }

    /**
     * Clear the cart
     */
    public function destroy(Request $request)
    {
        $user = $request->user();
        Cache::forget("cart_{$user->id}");
        
        return response()->json(['success' => true]);
    }
}
