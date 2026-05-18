<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;

class ProcessSalesInventory implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $ordersChunk;

    public function __construct($ordersChunk)
    {
        $this->ordersChunk = $ordersChunk;
    }


  public function handle()
{
    foreach ($this->ordersChunk as $order) {
        usleep(10000);
        $order->update(['delivered' => true]);
    }

    $count = \Cache::increment('finished_chunks_count');

    if ($count == 5) {
        $startTime = \Cache::get('parallel_start_time');
        $endTime = microtime(true);
        $totalTime = round($endTime - $startTime, 2);

        echo " ALL CHUNKS FINISHED! \n";
        echo " Total Parallel Time: " . $totalTime . " seconds \n";
    } else {
        echo "Chunk processed... ($count/5) \n";
    }
}
}
