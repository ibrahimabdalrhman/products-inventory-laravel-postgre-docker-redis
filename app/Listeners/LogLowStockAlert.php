<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class LogLowStockAlert implements ShouldQueue
{
    # Process on the 'alerts' Redis queue
    public string $queue = 'alerts';

    public int $tries = 3;

    public function handle(LowStockDetected $event): void
    {
        Log::warning('Low stock alert', [
            'product_id' => $event->product->id,
            'sku'        => $event->product->sku,
            'name'       => $event->product->name,
            'stock'      => $event->product->stock_quantity,
            'threshold'  => $event->product->low_stock_threshold,
        ]);
    }
}
