<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DispatchMode;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Captain;
use App\Models\DispatchSetting;
use App\Models\Order;
use App\Services\Dispatch\DispatchEngine;
use App\Services\Finance\CashCustodyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class DispatchControlController extends Controller
{
    public function __construct(
        private readonly DispatchEngine $dispatchEngine,
        private readonly CashCustodyService $cashService,
    ) {}

    public function liveState(Request $request): JsonResponse
    {
        $this->authorizeStaff($request);

        return response()->json([
            'settings' => DispatchSetting::current(),
            'pending_orders' => Order::with(['subOrders.store', 'address', 'customer'])
                ->where('status', OrderStatus::PENDING_DISPATCH->value)
                ->latest()
                ->get(),
            'active_orders' => Order::with(['subOrders.store', 'address', 'customer', 'captain.user'])
                ->whereIn('status', [
                    OrderStatus::ASSIGNED->value,
                    OrderStatus::HEADING_TO_STORE->value,
                    OrderStatus::ARRIVED_AT_STORE->value,
                    OrderStatus::ON_THE_WAY->value,
                ])
                ->latest()
                ->get(),
            'captains' => Captain::with('user')->get(),
        ]);
    }

    public function updateMode(Request $request): JsonResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'dispatch_mode' => ['required', Rule::enum(DispatchMode::class)],
        ]);

        $settings = DispatchSetting::current();
        $settings->update([
            'dispatch_mode' => $validated['dispatch_mode'],
            'updated_by_staff_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'تم تحديث وضع التوزيع بنجاح.',
            'settings' => $settings,
        ]);
    }

    public function assignManual(Request $request, Order $order): JsonResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'captain_id' => ['required', 'integer', 'exists:captains,id'],
            'delivery_fee' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $assignment = $this->dispatchEngine->dispatch(
                order: $order,
                manualCaptainId: (int) $validated['captain_id'],
                deliveryFee: (float) $validated['delivery_fee']
            );

            return response()->json([
                'message' => 'تم تحديد سعر التوصيل وإسناد الطلب للكابتن بنجاح.',
                'assignment' => $assignment,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function settleCash(Request $request, Captain $captain): JsonResponse
    {
        if ($request->user()->role !== UserRole::FINANCE_ADMIN) {
            return response()->json(['message' => 'تصفية الكاش متاحة للإدارة المالية فقط (BR-06).'], 403);
        }

        $validated = $request->validate([
            'settled_amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $settlement = $this->cashService->settleCaptainCash(
                captainId: $captain->id,
                staffId: $request->user()->id,
                settledAmount: (float) $validated['settled_amount'],
                notes: $validated['notes'] ?? null
            );

            return response()->json([
                'message' => 'تمت تصفية واستلام الكاش وإصدار سند القبض بنجاح.',
                'settlement' => $settlement,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function authorizeStaff(Request $request): void
    {
        abort_unless(
            in_array($request->user()->role, [UserRole::DISPATCHER, UserRole::FINANCE_ADMIN], true),
            403,
            'غير مصرح لك بالوصول لغرفة العمليات.'
        );
    }
}