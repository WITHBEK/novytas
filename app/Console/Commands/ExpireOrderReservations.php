<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\PaymentStatus;
use App\Services\PaymentService;
use App\Services\StockService;
use Illuminate\Console\Command;

class ExpireOrderReservations extends Command
{
    protected $signature = 'orders:expire-reservations';

    protected $description = 'Cancel unpaid orders whose stock reservation has run out and return the stock';

    public function handle(PaymentService $payments): int
    {
        $expired = 0;
        $skipped = 0;
        Order::where('stock_state', StockService::RESERVED)->where('reservation_expires_at', '<', now())
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->chunkById(100, function ($orders) use ($payments, &$expired, &$skipped) {
                foreach ($orders as $order) {
                    $payments->expire($order) ? $expired++ : $skipped++;
                }
            });
        $this->info("Expired {$expired} order(s), skipped {$skipped}.");

        return self::SUCCESS;
    }
}
