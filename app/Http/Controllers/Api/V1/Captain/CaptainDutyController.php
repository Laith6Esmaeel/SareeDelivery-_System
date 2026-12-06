<?php

namespace App\Http\Controllers\Api\V1\Captain;

use App\Enums\CaptainStatus;
use App\Enums\OrderStatus;
use App\Events\CaptainLocationMoved;
use App\Events\FleetTelemetryUpdated;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaptainDutyController extends Controller
{
    public function toggleDuty(Request $request): JsonResponse
    {
        $captain = $request->user()->captainProfile;
        if (! $captain) {
            return response()->json(['message' => 'هذا الحساب لا يملك ملف كابتن توصيل.'], 403);
        }

        $validated = $request->validate([
            'is_online' => ['required', 'boolean'],
        ]);

        if (! $validated['is_online'] && $captain->status === CaptainStatus::BUSY) {
            return response()->json(['message' => 'لا يمكنك إغلاق وضع الاتصال أثناء وجود طلب نشط في عهدتك.'], 422);
        }

        $captain->update([
            'is_online' => $validated['is_online'],
        ]);

        broadcast(new FleetTelemetryUpdated('CAPTAIN_DUTY_CHANGED', [
            'captain_id' => $captain->id,
            'is_online' => $captain->is_online,
            'status' => $captain->status->value,
        ]));

        return response()->json([
            'message' => $captain->is_online ? 'أنت الآن متصل وجاهز لاستقبال الطلبات.' : 'تم إيقاف استقبال الطلبات.',
            'captain' => $captain,
        ]);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $captain = $request->user()->captainProfile;
        if (! $captain) {
            return response()->json(['message' => 'غير مصرح.'], 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
        ]);

        $captain->update([
            'current_lat' => $validated['latitude'],
            'current_lng' => $validated['longitude'],
            'last_location_at' => now(),
        ]);

        // إذا كان الكابتن ينفذ طلباً حالياً، بث موقعه مباشرة لشاشة التتبع لدى العميل
        $activeOrder = $captain->orders()
            ->whereIn('status', [
                OrderStatus::HEADING_TO_STORE->value,
                OrderStatus::ARRIVED_AT_STORE->value,
                OrderStatus::ON_THE_WAY->value,
            ])
            ->first();

        if ($activeOrder) {
            broadcast(new CaptainLocationMoved(
                orderId: $activeOrder->id,
                captain: $captain,
                speed: (float) ($validated['speed'] ?? 0),
                heading: (float) ($validated['heading'] ?? 0)
            ));
        }

        broadcast(new FleetTelemetryUpdated('CAPTAIN_LOCATION_UPDATED', [
            'captain_id' => $captain->id,
            'latitude' => $captain->current_lat,
            'longitude' => $captain->current_lng,
            'status' => $captain->status->value,
            'is_online' => $captain->is_online,
        ]));

        return response()->json(['status' => 'ok']);
    }

    public function custodySummary(Request $request): JsonResponse
    {
        $captain = $request->user()->captainProfile;
        if (! $captain) {
            return response()->json(['message' => 'غير مصرح.'], 403);
        }

        $usagePercent = $captain->custodyUsagePercentage();
        $ledger = $captain->custodyLedger()
            ->with(['order:id,order_number', 'settlement:id,receipt_number'])
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json([
            'current_cash_custody' => (float) $captain->current_cash_custody,
            'max_cash_limit' => (float) $captain->max_cash_limit,
            'remaining_capacity' => max(0, (float) $captain->max_cash_limit - (float) $captain->current_cash_custody),
            'usage_percentage' => $usagePercent,
            'is_near_limit' => $usagePercent >= 80.0,
            'is_blocked_by_limit' => $usagePercent >= 100.0,
            'ledger' => $ledger,
        ]);
    }
}