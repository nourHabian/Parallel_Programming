<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Product;
use App\Models\Cart;
use Illuminate\Support\Facades\Hash;

class UserCartSeeder extends Seeder
{
    public function run()
    {
        $user = User::firstOrCreate(
            ['email' => 'nourhabian04@gmail.com'],
            [
                'name' => 'Nour Habian',
                'password' => Hash::make('password123'),
                'balance' => 5000000,
            ]
        );

        $cart = $user->cart ?: Cart::create(['user_id' => $user->id]);

        // $allProducts = Product::all();

        // if ($allProducts->isEmpty()) {
        //     $this->command->warn("No products found in database. Please seed products first!");
        //     return;
        // }

        // foreach ($allProducts as $product) {
        //     $cart->products()->syncWithoutDetaching([
        //         $product->id => ['quantity' => 1]
        //     ]);
        // }

        // $this->command->info("User 'Nour' now has a cart full of all available products!");
    }
}
