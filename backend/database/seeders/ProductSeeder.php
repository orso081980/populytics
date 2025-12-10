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
            [
                'name' => 'Demogorgon on Fire',
                'description' => 'Exclusive Stranger Things Pop! Premium Demogorgon on Fire.',
                'price' => 16.00,
                'stock' => 15,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw7027cc45/images/funko/upload/1/88400a_POPPREMIUM_ST_DemogotgonOnFire_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Dustin Henderson (Battle Damaged)',
                'description' => 'Exclusive Stranger Things Pop! Dustin Henderson in battle damaged form.',
                'price' => 16.00,
                'stock' => 20,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw40707ee3/images/funko/upload/1/88556_POP_ST_S5_POP-17_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Nancy Wheeler with Shotgun',
                'description' => 'Web exclusive Stranger Things Pop! Nancy Wheeler with shotgun.',
                'price' => 16.00,
                'stock' => 12,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw8d63df1f/images/funko/upload/1/88650_POP_ST_S5_POP-19_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Joyce Byers with Axe',
                'description' => 'Exclusive Stranger Things Pop! Joyce Byers armed with an axe.',
                'price' => 16.00,
                'stock' => 10,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw29bc1405/images/funko/upload/1/88519_POP_ST_S5_POP-18_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Robin Buckley with Flashlight',
                'description' => 'Exclusive Stranger Things Pop! Robin Buckley holding a flashlight.',
                'price' => 16.00,
                'stock' => 18,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw637038fd/images/funko/upload/1/88521_POP_ST_S5_POP-16_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Steve Harrington',
                'description' => 'Classic Stranger Things Pop! Steve Harrington.',
                'price' => 13.00,
                'stock' => 25,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dwdba6df8f/images/funko/upload/1/88523_POP_ST_S5_POP-14_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Patch (Flocked)',
                'description' => 'Keep an eye out for Cruella de Vil with this exclusive, flocked POP! Patch!',
                'price' => 16.00,
                'stock' => 25,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dw838e45c1/images/funko/upload/1/91646PKG_101Dalmatians_PatchFLOCKED_POP_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Oogie Boogie (Patchwork)',
                'description' => 'What’s this? POP! Oogie Boogie has traveled all the way from Halloween Town to join your Disney Tim Burton’s The Nightmare Before Christmas lineup! ',
                'price' => 13.00,
                'stock' => 10,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dwed965dc6/images/funko/upload/1/86148_TNBCPatchwork_OogieBoogie_POP_GLAM-WEB.png?sw=800&sh=800',
            ],
            [
                'name' => 'Sally (Patchwork)',
                'description' => 'What’s this? POP! Sally has traveled all the way from Halloween Town to join your Disney Tim Burton’s The Nightmare Before Christmas lineup!',
                'price' => 13.00,
                'stock' => 15,
                'image_url' => 'https://funko.com/dw/image/v2/BGTS_PRD/on/demandware.static/-/Sites-funko-master-catalog/default/dwab6593cc/images/funko/upload/1/86149_TNBCPatchwork_Sally_POP_GLAM-WEB.png?sw=800&sh=800',
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
