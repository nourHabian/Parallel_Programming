<?php

namespace Database\Seeders;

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
        $products = [];

        foreach ($stores as $store) {
            for ($i = 0; $i < 1000; $i++) {

                $products[] = [
                    'name' => fake()->words(3, true),
                    'quantity' => fake()->numberBetween(10, 100),
                    'price' => fake()->randomFloat(2, 5, 500),
                    'store_id' => $store->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($products) >= $batchSize) {
                    DB::table('products')->insert($products);
                    $products = [];
                }
            }
        }

        if (!empty($products)) {
            DB::table('products')->insert($products);
        }

        User::factory(10)->create();
    }
}
