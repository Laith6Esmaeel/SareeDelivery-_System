<?php

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('captain.{captainId}', function (User $user, int $captainId): bool {
    return $user->role === UserRole::CAPTAIN
        && $user->captainProfile?->id === $captainId;
});

Broadcast::channel('order.{orderId}', function (User $user, int $orderId): bool {
    $order = Order::find($orderId);
    if (! $order) {
        return false;
    }

    if ($order->customer_id === $user->id) {
        return true;
    }

    if ($user->role === UserRole::CAPTAIN && $order->captain_id === $user->captainProfile?->id) {
        return true;
    }

    return in_array($user->role, [UserRole::DISPATCHER, UserRole::FINANCE_ADMIN], true);
});

Broadcast::channel('operations.room', function (User $user): bool {
    return in_array($user->role, [UserRole::DISPATCHER, UserRole::FINANCE_ADMIN], true);
});