<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $stores = Store::factory(100)->create();

        $batchSize = 1000;
        $productData = [];

        foreach ($stores as $store) {
            for ($i = 0; $i < 100; $i++) {

                $productData[] = [
                    'name' => fake()->words(3, true),
                    'quantity' => fake()->numberBetween(10, 100),
                    'price' => fake()->randomFloat(2, 5, 500),
                    'store_id' => $store->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($productData) >= $batchSize) {
                    DB::table('products')->insert($productData);
                    $productData = [];
                }
            }
        }

        if (!empty($productData)) {
            DB::table('products')->insert($productData);
        }

        User::factory(10)->create();

        $users = User::all();
        $products = Product::all();

        for ($i = 0; $i < 500; $i++) {

            $order = Order::create([
                'user_id' => $users->random()->id,
                'delivered' => fake()->boolean(80), // 80% delivered
                'total_price' => 0, // we’ll calculate later
            ]);

            $itemsCount = rand(1, 5);
            $total = 0;

            for ($j = 0; $j < $itemsCount; $j++) {

                $product = $products->random();
                $qty = rand(1, 5);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                ]);

                $total += $product->price * $qty;
            }

            $order->update([
                'total_price' => $total,
            ]);
        }
    }
}
