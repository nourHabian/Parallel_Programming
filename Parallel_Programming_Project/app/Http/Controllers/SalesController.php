<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Jobs\ProcessSalesInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
class SalesController extends Controller
{
    // Step 1: Generate 1000 orders for testing
    public function seedData()
    {
        $user = \App\Models\User::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Tuka',
                'email' => 'tuka@example.com',
                'password' => bcrypt('password'),
            ]
        );

        for ($i = 0; $i < 1000; $i++) {
            Order::create([
                'user_id' => $user->id,
                'total_price' => rand(100, 5000),
                'delivered' => false
            ]);
        }
        return "1000 orders generated successfully ";
    }
    // Step 2: Sequential Processing (The Slow Way)
    public function runSequential()
    {
        // Reset all orders to not delivered
        Order::query()->update(['delivered' => false]);

        $startTime = microtime(true);

        $orders = Order::where('delivered', false)->get();
        foreach ($orders as $order) {
            usleep(10000); // 0.01s artificial delay per order
            $order->update(['delivered' => true]);
        }

        $endTime = microtime(true);
        $totalTime = round($endTime - $startTime, 2);

        return "Total time (Sequential): " . $totalTime . " seconds.";
    }

    // Step 3: Parallel Processing (The Fast Way)
    public function runParallel()
    {
        Order::where('delivered', true)->update(['delivered' => false]);

        $orders = Order::where('delivered', false)->get();
        $chunks = $orders->chunk(200);

        \Cache::put('parallel_start_time', microtime(true));

        \Cache::put('finished_chunks_count', 0);

        foreach ($chunks as $chunk) {
            ProcessSalesInventory::dispatch($chunk);
        }

        return "Parallel Processing Started! Check the Terminals for Total Time.";
    }
    public function checkout()
{
    try {

        //ايا عملية بعد هاد السطر منعتبرها عملية مؤقته بجوز تتم وبجوز لا Transaction
        DB::beginTransaction();
        $order = Order::create([
            'user_id' => 1,
            'total_price' => 1500,
            'delivered' => false
        ]);
        DB::table('products')
            ->where('id', 5)
            //quantity
            ->decrement('wrong_column_name', 1);


        DB::commit();

        return response()->json([
            "message" => "Checkout completed successfully."
        ]);

    } catch (Exception $e) {

        DB::rollBack();

        return response()->json([
            "error" => "The checkout process failed and all changes were rolled back.",
            "reason" => $e->getMessage()
        ], 500);
    }
}
}
