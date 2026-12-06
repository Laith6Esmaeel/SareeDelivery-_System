<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FleetTelemetryUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $eventType,
        public readonly array $payload
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('operations.room'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'FleetTelemetryUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->eventType,
            'data' => $this->payload,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}