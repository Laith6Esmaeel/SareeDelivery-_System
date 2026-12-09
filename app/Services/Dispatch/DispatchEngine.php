<?php

namespace App\Services\Dispatch;

use App\Enums\AssignmentStatus;
use App\Enums\DispatchMode;
use App\Enums\OrderStatus;
use App\Events\FleetTelemetryUpdated;
use App\Events\OrderOfferReceived;
use App\Events\OrderStepProgressed;
use App\Jobs\HandleAssignmentTimeoutJob;
use App\Models\DispatchSetting;
use App\Models\Order;
use App\Models\OrderAssignment;
use App\Services\Dispatch\Contracts\DispatchStrategyInterface;
use App\Services\Dispatch\Strategies\AutoSmartDispatchStrategy;
use App\Services\Dispatch\Strategies\ManualDispatchStrategy;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class DispatchEngine
{
    public function __construct(
        private readonly AutoSmartDispatchStrategy $autoStrategy,
        private readonly ManualDispatchStrategy $manualStrategy,
    ) {}

    /**
     * إسناد الطلب لكابتن مع تثبيت أجرة التوصيل المطلوبة من العميل لحظة الإسناد
     */
    public function dispatch(
        Order $order,
        ?int $manualCaptainId = null,
        ?float $deliveryFee = null
    ): ?OrderAssignment {
        $strategy = $manualCaptainId !== null ? $this->manualStrategy : $this->autoStrategy;

        return $this->executeWithStrategy($order, $strategy, $manualCaptainId, $deliveryFee);
    }

    private function executeWithStrategy(
        Order $order,
        DispatchStrategyInterface $strategy,
        ?int $targetCaptainId = null,
        ?float $deliveryFee = null
    ): ?OrderAssignment {
        if ($deliveryFee !== null && $deliveryFee < 0) {
            throw new InvalidArgumentException('لا يمكن أن يكون سعر التوصيل قيمة سالبة.');
        }

        $assignment = DB::transaction(function () use ($order, $strategy, $targetCaptainId, $deliveryFee): ?OrderAssignment {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::PENDING_DISPATCH) {
                throw new RuntimeException('الطلب ليس في حالة انتظار التوزيع حالياً.');
            }

            // تثبيت سعر التوصيل وحساب الإجمالي النهائي المطلوب كاش من العميل
            // if ($deliveryFee !== null) {
            //     $fee = round($deliveryFee, 2);
            //     $grandTotal = round((float) $lockedOrder->items_total_amount + $fee, 2);

            //     $lockedOrder->update([
            //         'shared_delivery_fee' => $fee,
            //         'total_cash_to_collect' => $grandTotal,
            //     ]);
            // }
// تثبيت سعر التوصيل وتطبيق أي كود خصم مرتبط بأجرة التوصيل
            if ($deliveryFee !== null) {
                $fee = round($deliveryFee, 2);
                $discount = app(\App\Services\Promo\PromoCodeService::class)
                    ->applyDeliveryDiscountOnDispatch($lockedOrder, $fee);

                $grandTotal = max(0.0, round((float) $lockedOrder->items_total_amount + $fee - $discount, 2));

                $lockedOrder->update([
                    'shared_delivery_fee' => $fee,
                    'discount_amount' => $discount,
                    'total_cash_to_collect' => $grandTotal,
                    'is_scheduled_released' => true,
                ]);
            }
            
            $lockedOrder->assignments()
                ->where('status', AssignmentStatus::OFFERED->value)
                ->update([
                    'status' => AssignmentStatus::REVOKED->value,
                    'responded_at' => now(),
                ]);

            // يفحص selectCaptain تلقائياً قاعدة BR-02 بناءً على total_cash_to_collect الجديد
            $captain = $strategy->selectCaptain($lockedOrder, $targetCaptainId);
            if (! $captain) {
                return null;
            }

            $timeoutSeconds = DispatchSetting::current()->offer_timeout_seconds;
            $now = now();

            $newAssignment = OrderAssignment::create([
                'order_id' => $lockedOrder->id,
                'captain_id' => $captain->id,
                'dispatch_type' => $strategy->mode(),
                'status' => AssignmentStatus::OFFERED,
                'assigned_at' => $now,
                'expires_at' => $now->copy()->addSeconds($timeoutSeconds),
            ]);

            $lockedOrder->update([
                'status' => OrderStatus::ASSIGNED,
            ]);

            return $newAssignment->load(['order.subOrders.store', 'order.address', 'captain.user']);
        });

        if ($assignment) {
            HandleAssignmentTimeoutJob::dispatch($assignment->id)
                ->delay($assignment->expires_at);

            broadcast(new OrderOfferReceived($assignment));
            broadcast(new OrderStepProgressed($assignment->order));

            broadcast(new FleetTelemetryUpdated('ORDER_ASSIGNED', [
                'order_id' => $assignment->order_id,
                'order_number' => $assignment->order->order_number,
                'captain_id' => $assignment->captain_id,
                'captain_name' => $assignment->captain->user->name,
                'delivery_fee' => (float) $assignment->order->shared_delivery_fee,
                'total_cash' => (float) $assignment->order->total_cash_to_collect,
                'dispatch_type' => $assignment->dispatch_type->value,
            ]));
        }

        return $assignment;
    }

    /**
     * معالجة رفض الكابتن أو انتهاء مهلة الـ 45 ثانية وإعادة التوزيع تلقائياً مع الحفاظ على سعر التوصيل المحدد
     */
    public function handleTimeoutOrRejection(
        OrderAssignment $assignment,
        string $reason,
        bool $isExpired = false
    ): ?OrderAssignment {
        $order = DB::transaction(function () use ($assignment, $reason, $isExpired): ?Order {
            $lockedAssignment = OrderAssignment::whereKey($assignment->id)->lockForUpdate()->first();

            if (! $lockedAssignment || $lockedAssignment->status !== AssignmentStatus::OFFERED) {
                return null;
            }

            $lockedAssignment->update([
                'status' => $isExpired ? AssignmentStatus::EXPIRED : AssignmentStatus::REJECTED,
                'responded_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $lockedOrder = Order::whereKey($lockedAssignment->order_id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === OrderStatus::ASSIGNED && $lockedOrder->captain_id === null) {
                $lockedOrder->update([
                    'status' => OrderStatus::PENDING_DISPATCH,
                ]);

                return $lockedOrder;
            }

            return null;
        });

        if (! $order) {
            return null;
        }

        broadcast(new FleetTelemetryUpdated('ORDER_REQUEUED', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'reason' => $reason,
        ]));

        if (DispatchSetting::current()->dispatch_mode === DispatchMode::AUTO_SMART) {
            return $this->dispatch($order);
        }

        return null;
    }
}