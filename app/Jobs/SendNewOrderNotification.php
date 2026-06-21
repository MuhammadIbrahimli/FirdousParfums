<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Notifications\OrderNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNewOrderNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function handle(OrderNotificationService $notificationService): void
    {
        $notificationService->notify($this->order);
    }
}
