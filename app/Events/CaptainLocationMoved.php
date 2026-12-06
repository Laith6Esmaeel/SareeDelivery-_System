<?php

namespace App\Events;

use App\Models\Captain;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CaptainLocationMoved implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $orderId,
        public readonly Captain $captain,
        public readonly float $speed = 0.0,
        public readonly float $heading = 0.0
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('order.' . $this->orderId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'CaptainLocationMoved';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->orderId,
            'captain_id' => $this->captain->id,
            'latitude' => $this->captain->current_lat,
            'longitude' => $this->captain->current_lng,
            'speed' => $this->speed,
            'heading' => $this->heading,
            'updated_at' => now()->toIso8601String(),
        ];
    }
}