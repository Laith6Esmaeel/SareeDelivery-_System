<?php

namespace App\Services\Dispatch\Strategies;

use App\Enums\AssignmentStatus;
use App\Enums\CaptainStatus;
use App\Enums\DispatchMode;
use App\Models\Captain;
use App\Models\DispatchSetting;
use App\Models\Order;
use App\Services\Dispatch\Contracts\DispatchStrategyInterface;

class AutoSmartDispatchStrategy implements DispatchStrategyInterface
{
    public function mode(): DispatchMode
    {
        return DispatchMode::AUTO_SMART;
    }

    public function selectCaptain(Order $order, ?int $targetCaptainId = null): ?Captain
    {
        $coords = $order->getFirstPickupCoordinates();
        if (! $coords) {
            return null;
        }

        $settings = DispatchSetting::current();
        $orderTotal = (float) $order->total_cash_to_collect;

        $excludedCaptainIds = $order->assignments()
            ->whereIn('status', [
                AssignmentStatus::REJECTED->value,
                AssignmentStatus::EXPIRED->value,
                AssignmentStatus::REVOKED->value,
            ])
            ->pluck('captain_id')
            ->toArray();

        $candidates = Captain::query()
            ->with('user')
            ->where('is_online', true)
            ->where('status', CaptainStatus::IDLE->value)
            ->whereRaw('(current_cash_custody + ?) <= max_cash_limit', [$orderTotal])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->when(! empty($excludedCaptainIds), fn ($q) => $q->whereNotIn('id', $excludedCaptainIds))
            ->withinRadius($coords['lat'], $coords['lng'], $settings->max_search_radius_meters)
            ->limit(10)
            ->get();

        return $candidates->first(fn (Captain $captain) => $captain->canAcceptOrder($orderTotal));
    }
}
// namespace App\Services\Dispatch\Strategies;

// use App\Enums\AssignmentStatus;
// use App\Enums\CaptainStatus;
// use App\Enums\DispatchMode;
// use App\Models\Captain;
// use App\Models\DispatchSetting;
// use App\Models\Order;
// use App\Services\Dispatch\Contracts\DispatchStrategyInterface;

// class AutoSmartDispatchStrategy implements DispatchStrategyInterface
// {
//     public function mode(): DispatchMode
//     {
//         return DispatchMode::AUTO_SMART;
//     }

//     public function selectCaptain(Order $order, ?int $targetCaptainId = null): ?Captain
//     {
//         $firstSubOrder = $order->subOrders()->with('store')->orderBy('pickup_sequence')->first();
//         if (! $firstSubOrder || ! $firstSubOrder->store) {
//             return null;
//         }

//         $store = $firstSubOrder->store;
//         $settings = DispatchSetting::current();
//         $orderTotal = (float) $order->total_cash_to_collect;

//         // جلب معرفات الكباتن الذين رفضوا هذا الطلب أو انتهت مهلتهم سابقاً
//         $excludedCaptainIds = $order->assignments()
//             ->whereIn('status', [
//                 AssignmentStatus::REJECTED->value,
//                 AssignmentStatus::EXPIRED->value,
//                 AssignmentStatus::REVOKED->value,
//             ])
//             ->pluck('captain_id')
//             ->toArray();

//         $candidates = Captain::query()
//             ->with('user')
//             ->where('is_online', true)
//             ->where('status', CaptainStatus::IDLE->value)
//             ->whereRaw('(current_cash_custody + ?) <= max_cash_limit', [$orderTotal])
//             ->whereHas('user', fn ($q) => $q->where('is_active', true))
//             ->when(! empty($excludedCaptainIds), fn ($q) => $q->whereNotIn('id', $excludedCaptainIds))
//             ->withinRadius($store->latitude, $store->longitude, $settings->max_search_radius_meters)
//             ->limit(10)
//             ->get();

//         return $candidates->first(fn (Captain $captain) => $captain->canAcceptOrder($orderTotal));
//     }
// }