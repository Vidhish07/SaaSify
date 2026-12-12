<?php

namespace App\Jobs;

use App\Models\Order;
use App\Notifications\OrderStatusChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendOrderNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $orderId,
        public string $message,
    ) {}

    public function handle(): void
    {
        $order = Order::query()->with('customer')->find($this->orderId);

        if (! $order) {
            return;
        }

        $order->customer->notify(new OrderStatusChanged($order, $this->message));

        Log::info('foodflow.order_notification', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'message' => $this->message,
        ]);
    }
}
