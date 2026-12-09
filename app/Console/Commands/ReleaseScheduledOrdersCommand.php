<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Events\FleetTelemetryUpdated;
use App\Models\Order;
use Illuminate\Console\Command;

class ReleaseScheduledOrdersCommand extends Command
{
    protected $signature = 'saree:release-scheduled-orders';

    protected $description = 'إظهار الطلبات المجدولة في غرفة العمليات قبل موعد التوصيل بـ 30 دقيقة';

    public function handle(): int
    {
        $dueOrders = Order::where('status', OrderStatus::PENDING_DISPATCH->value)
            ->where('is_scheduled_released', false)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', now()->addMinutes(30))
            ->get();

        foreach ($dueOrders as $order) {
            $order->update(['is_scheduled_released' => true]);

            broadcast(new FleetTelemetryUpdated('SCHEDULED_ORDER_DUE', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'scheduled_for' => $order->scheduled_for?->format('Y-m-d H:i'),
            ]));
        }

        return self::SUCCESS;
    }
}