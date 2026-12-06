<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStepProgressed implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Order $order
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('order.' . $this->order->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OrderStepProgressed';
    }

    public function broadcastWith(): array
    {
        $this->order->loadMissing(['captain.user', 'subOrders.store']);

        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'status' => $this->order->status->value,
            'status_label' => $this->order->status->label(),
            'captain' => $this->order->captain ? [
                'id' => $this->order->captain->id,
                'name' => $this->order->captain->user->name,
                'phone' => $this->order->captain->user->phone,
                'vehicle_plate' => $this->order->captain->vehicle_plate,
                'vehicle_model' => $this->order->captain->vehicle_model,
                'latitude' => $this->order->captain->current_lat,
                'longitude' => $this->order->captain->current_lng,
            ] : null,
            'sub_orders' => $this->order->subOrders->map(fn ($sub) => [
                'id' => $sub->id,
                'sequence' => $sub->pickup_sequence,
                'store_name' => $sub->store->name,
                'pickup_status' => $sub->pickup_status->value,
                'pickup_status_label' => $sub->pickup_status->label(),
            ])->values(),
        ];
    }
}