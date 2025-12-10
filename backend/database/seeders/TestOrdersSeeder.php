<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TestOrdersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::where('is_admin', false)->get();
        $products = Product::all();

        if ($users->isEmpty() || $products->isEmpty()) {
            return; // nothing to seed against
        }

        $statuses = ['ACCEPTED', 'PROCESSING', 'COMPLETED', 'CANCELLED'];

        $totalOrders = 12;

        for ($i = 0; $i < $totalOrders; $i++) {
            DB::transaction(function () use ($users, $products, $statuses) {
                $user = $users->random();

                // Generate random date between 30 days ago and now
                $startDate = now()->subDays(30);
                $endDate = now();
                $randomTimestamp = rand($startDate->timestamp, $endDate->timestamp);
                $randomDate = \Carbon\Carbon::createFromTimestamp($randomTimestamp);

                $order = Order::create([
                    'order_id' => 'ORD-' . strtoupper(Str::random(10)),
                    'user_id' => $user->id,
                    'total_amount' => 0,
                    'status' => $statuses[array_rand($statuses)],
                    'created_at' => $randomDate,
                    'updated_at' => $randomDate,
                ]);

                $itemsCount = rand(1, 5);
                $total = 0;

                $picked = $products->random(min($itemsCount, $products->count()));
                $picked = $picked instanceof Product ? collect([$picked]) : $picked;

                foreach ($picked as $product) {
                    if ($product->stock <= 0) {
                        continue;
                    }

                    $qty = rand(1, min(3, $product->stock));
                    $price = $product->price;
                    $lineTotal = bcmul((string)$price, (string)$qty, 2);

                    OrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'price_per_unit' => $price,
                        'total_price' => $lineTotal,
                        'created_at' => $randomDate,
                        'updated_at' => $randomDate,
                    ]);

                    $product->decrement('stock', $qty);

                    $total = bcadd((string)$total, (string)$lineTotal, 2);
                }

                $order->update(['total_amount' => $total]);
            });
        }
    }
}
