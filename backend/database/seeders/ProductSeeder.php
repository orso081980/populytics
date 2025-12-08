<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Lilith with Bubble Gun',
                'description' => 'POP! Lilith is setting a course for your collection!',
                'price' => 14.99,
                'stock' => 10,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dwf62668fd/images/funko/upload/1/88570_OP_S12_Lilith_POP_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Rides Deluxe Brook with Shark Submerge',
                'description' => 'Brook with his signature shark submarine in this deluxe POP! ride',
                'price' => 29.99,
                'stock' => 20,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw8f568448/images/funko/upload/1/88131_OP_Brook_POP_RIDES_DLX_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Monkey D. Luffy (Whole Cake Arc) - Exclusive',
                'description' => 'Monkey D. Luffy is determined to become the Pirate King by finding Gol D. Roger\'s legendary treasure.',
                'price' => 14.99,
                'stock' => 30,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw033245cd/images/funko/upload/1/88259_OP_LuffyWholeCake_POP_GLAM-WEB.png?sw=800&sh=800',
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
