<?php

namespace App\Events;

use App\Models\OrderAssignment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderOfferReceived implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly OrderAssignment $assignment
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('captain.' . $this->assignment->captain_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OrderOfferReceived';
    }

    public function broadcastWith(): array
    {
        $order = $this->assignment->order;

        return [
            'assignment_id' => $this->assignment->id,
            'expires_at' => $this->assignment->expires_at->toIso8601String(),
            'remaining_seconds' => max(0, now()->diffInSeconds($this->assignment->expires_at, false)),
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'order_type' => $order->order_type,
                'order_type_label' => $order->order_type_label,
                'errand_category' => $order->errand_category,
                'errand_description' => $order->errand_description,
                'errand_attachment_url' => $order->errand_attachment_url,
                'pickup_address' => $order->pickup_address,
                'requires_cash_advance' => $order->requires_cash_advance,
                'total_cash_to_collect' => (float) $order->total_cash_to_collect,
                'shared_delivery_fee' => (float) $order->shared_delivery_fee,
                'cash_note' => $order->cash_note,
                'customer_address' => [
                    'label' => $order->address->label,
                    'street_details' => $order->address->street_details,
                    'latitude' => $order->address->latitude,
                    'longitude' => $order->address->longitude,
                ],
                'stores' => $order->subOrders->map(fn ($sub) => [
                    'sub_order_id' => $sub->id,
                    'sequence' => $sub->pickup_sequence,
                    'store_name' => $sub->store->name,
                    'address_text' => $sub->store->address_text,
                    'latitude' => $sub->store->latitude,
                    'longitude' => $sub->store->longitude,
                    'subtotal' => (float) $sub->store_subtotal,
                ])->values(),
            ],
        ];
    }
}
// namespace App\Events;

// use App\Models\OrderAssignment;
// use Illuminate\Broadcasting\InteractsWithSockets;
// use Illuminate\Broadcasting\PrivateChannel;
// use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
// use Illuminate\Foundation\Events\Dispatchable;
// use Illuminate\Queue\SerializesModels;

// class OrderOfferReceived implements ShouldBroadcastNow
// {
//     use Dispatchable, InteractsWithSockets, SerializesModels;

//     public function __construct(
//         public readonly OrderAssignment $assignment
//     ) {}

//     public function broadcastOn(): array
//     {
//         return [
//             new PrivateChannel('captain.' . $this->assignment->captain_id),
//         ];
//     }

//     public function broadcastAs(): string
//     {
//         return 'OrderOfferReceived';
//     }

//     public function broadcastWith(): array
//     {
//         $order = $this->assignment->order;

//         return [
//             'assignment_id' => $this->assignment->id,
//             'expires_at' => $this->assignment->expires_at->toIso8601String(),
//             'remaining_seconds' => max(0, now()->diffInSeconds($this->assignment->expires_at, false)),
//             'order' => [
//                 'id' => $order->id,
//                 'order_number' => $order->order_number,
//                 'total_cash_to_collect' => (float) $order->total_cash_to_collect,
//                 'shared_delivery_fee' => (float) $order->shared_delivery_fee,
//                 'cash_note' => $order->cash_note,
//                 'customer_address' => [
//                     'label' => $order->address->label,
//                     'street_details' => $order->address->street_details,
//                     'latitude' => $order->address->latitude,
//                     'longitude' => $order->address->longitude,
//                 ],
//                 'stores' => $order->subOrders->map(fn ($sub) => [
//                     'sub_order_id' => $sub->id,
//                     'sequence' => $sub->pickup_sequence,
//                     'store_name' => $sub->store->name,
//                     'address_text' => $sub->store->address_text,
//                     'latitude' => $sub->store->latitude,
//                     'longitude' => $sub->store->longitude,
//                     'subtotal' => (float) $sub->store_subtotal,
//                 ])->values(),
//             ],
//         ];
//     }
// }