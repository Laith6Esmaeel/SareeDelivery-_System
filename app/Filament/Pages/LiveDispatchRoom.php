<?php

namespace App\Filament\Pages;

use App\Enums\AssignmentStatus;
use App\Enums\CaptainStatus;
use App\Enums\DispatchMode;
use App\Enums\OrderStatus;
use App\Events\OrderStepProgressed;
use App\Models\Captain;
use App\Models\DispatchSetting;
use App\Models\Order;
use App\Models\Store;
use App\Services\Dispatch\DispatchEngine;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Facades\Artisan;
class LiveDispatchRoom extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'غرفة العمليات والتوزيع الحي';

    protected static ?string $title = 'غرفة العمليات والتوزيع الحي (سريع ما بضيع)';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.live-dispatch-room';

    public ?int $selectedOrderId = null;

    public string $dispatchActionType = 'MANUAL'; // MANUAL | AUTO_SMART

    public float | string $deliveryFee = 10000;

    public ?int $revokingOrderId = null;

    public string $revokeReason = '';

    public function toggleDispatchMode(string $mode): void
    {
        $dispatchMode = DispatchMode::from($mode);
        $settings = DispatchSetting::current();

        $settings->update([
            'dispatch_mode' => $dispatchMode,
            'updated_by_staff_id' => auth()->id(),
        ]);

        Notification::make()
            ->title('تم تحديث آلية توزيع الطلبات')
            ->body('النظام يعمل الآن بوضع: ' . $dispatchMode->label())
            ->success()
            ->send();
    }

    /**
     * فتح نافذة تحديد سعر التوصيل وإسناد الطلب (يدوياً أو ذكياً)
     */
    public function openDispatchModal(int $orderId, string $actionType = 'MANUAL'): void
    {
        $order = Order::find($orderId);
        $this->selectedOrderId = $orderId;
        $this->dispatchActionType = $actionType;
        $this->deliveryFee = ($order && (float) $order->shared_delivery_fee > 0)
            ? (float) $order->shared_delivery_fee
            : 10000;
    }

    public function closeManualAssignModal(): void
    {
        $this->selectedOrderId = null;
    }

    public function openRevokeModal(int $orderId): void
    {
        $this->revokingOrderId = $orderId;
        $this->revokeReason = '';
    }

    public function closeRevokeModal(): void
    {
        $this->revokingOrderId = null;
        $this->revokeReason = '';
    }

    public function confirmRevokeOrder(): void
    {
        if (! $this->revokingOrderId) {
            return;
        }

        $reason = trim($this->revokeReason) !== '' ? $this->revokeReason : 'سحب طارئ من غرفة العمليات';

        try {
            $order = DB::transaction(function () use ($reason): Order {
                $lockedOrder = Order::whereKey($this->revokingOrderId)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->captain_id !== null) {
                    Captain::whereKey($lockedOrder->captain_id)->update([
                        'status' => CaptainStatus::IDLE,
                    ]);
                }

                $lockedOrder->assignments()
                    ->whereIn('status', [AssignmentStatus::OFFERED->value, AssignmentStatus::ACCEPTED->value])
                    ->update([
                        'status' => AssignmentStatus::REVOKED->value,
                        'responded_at' => now(),
                        'rejection_reason' => $reason,
                    ]);

                $lockedOrder->update([
                    'captain_id' => null,
                    'status' => OrderStatus::PENDING_DISPATCH,
                ]);

                return $lockedOrder;
            });

            broadcast(new OrderStepProgressed($order));

            $this->closeRevokeModal();

            Notification::make()
                ->title('تم سحب الطلب وإعادته للتوزيع')
                ->body("الطلب #{$order->order_number} أصبح الآن في طابور الانتظار لإسناده لكابتن بديل.")
                ->warning()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('تعذر سحب الطلب')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * إسناد الطلب يدوياً لكابتن محدد مع تثبيت سعر التوصيل المدخل
     */
    public function assignToCaptain(int $orderId, int $captainId): void
    {
        $fee = max(0, (float) $this->deliveryFee);

        try {
            $order = Order::findOrFail($orderId);
            $assignment = app(DispatchEngine::class)->dispatch($order, $captainId, $fee);

            $this->selectedOrderId = null;

            $totalCash = number_format((float) $assignment->order->total_cash_to_collect, 0);
            $formattedFee = number_format($fee, 0);

            Notification::make()
                ->title('تم تسعير التوصيل وإسناد الطلب بنجاح')
                ->body("الطلب #{$order->order_number} | أجرة التوصيل: {$formattedFee} ل.س | الإجمالي كاش: {$totalCash} ل.س")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('تعذر إسناد الطلب')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * تأكيد سعر التوصيل وتشغيل التوزيع التلقائي الذكي لاختيار أقرب كابتن
     */
    public function confirmAutoDispatch(): void
    {
        if (! $this->selectedOrderId) {
            return;
        }

        $fee = max(0, (float) $this->deliveryFee);

        try {
            $order = Order::findOrFail($this->selectedOrderId);
            $assignment = app(DispatchEngine::class)->dispatch($order, null, $fee);

            $this->selectedOrderId = null;

            if (! $assignment) {
                Notification::make()
                    ->title('تم حفظ سعر التوصيل ولكن لا يوجد كابتن متاح حالياً')
                    ->body('جميع الكباتن المتصلين إما مشغولون أو بلغوا سقف العهدة النقدية (BR-02).')
                    ->warning()
                    ->send();

                return;
            }

            $totalCash = number_format((float) $assignment->order->total_cash_to_collect, 0);
            $formattedFee = number_format($fee, 0);

            Notification::make()
                ->title('تم التسعير والترشيح الذكي بنجاح')
                ->body("أُسند الطلب #{$order->order_number} إلى {$assignment->captain->user->name} | التوصيل: {$formattedFee} ل.س | الإجمالي: {$totalCash} ل.س")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('خطأ في التوزيع')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getSelectedOrderProperty(): ?Order
    {
        if (! $this->selectedOrderId) {
            return null;
        }

        return Order::with(['subOrders.store', 'customer', 'address'])->find($this->selectedOrderId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    // public function getRankedCaptainsForSelectedOrderProperty(): array
    // {
    //     $order = $this->selectedOrder;
    //     if (! $order) {
    //         return [];
    //     }

    //     $firstStore = $order->subOrders->first()?->store;
    //     $fee = max(0, (float) $this->deliveryFee);
    //     $finalOrderTotal = (float) $order->items_total_amount + $fee;

    //     return Captain::with('user')
    //         ->where('is_online', true)
    //         ->where('status', CaptainStatus::IDLE->value)
    //         ->get()
    //         ->map(function (Captain $captain) use ($firstStore, $finalOrderTotal) {
    //             $distanceKm = 0.0;
    //             if ($firstStore) {
    //                 $latDiff = deg2rad($firstStore->latitude - $captain->current_lat);
    //                 $lngDiff = deg2rad($firstStore->longitude - $captain->current_lng);
    //                 $a = sin($latDiff / 2) ** 2 +
    //                     cos(deg2rad($captain->current_lat)) * cos(deg2rad($firstStore->latitude)) *
    //                     sin($lngDiff / 2) ** 2;
    //                 $distanceKm = round(6371 * 2 * asin(sqrt($a)), 2);
    //             }

    //             $withinCustodyLimit = $captain->canAcceptOrder($finalOrderTotal);

    //             return [
    //                 'id' => $captain->id,
    //                 'name' => $captain->user->name,
    //                 'phone' => $captain->user->phone,
    //                 'plate' => $captain->vehicle_plate,
    //                 'distance_km' => $distanceKm,
    //                 'eta_minutes' => max(2, (int) ceil($distanceKm * 3.5)),
    //                 'current_custody' => (float) $captain->current_cash_custody,
    //                 'max_limit' => (float) $captain->max_cash_limit,
    //                 'within_custody_limit' => $withinCustodyLimit,
    //             ];
    //         })
    //         ->sortBy('distance_km')
    //         ->values()
    //         ->all();
    // }
public function getRankedCaptainsForSelectedOrderProperty(): array
    {
        $order = $this->selectedOrder;
        if (! $order) {
            return [];
        }

        $pickupCoords = $order->getFirstPickupCoordinates();
        $fee = max(0, (float) $this->deliveryFee);
        $finalOrderTotal = (float) $order->items_total_amount + $fee;

        return Captain::with('user')
            ->where('is_online', true)
            ->where('status', CaptainStatus::IDLE->value)
            ->get()
            ->map(function (Captain $captain) use ($pickupCoords, $finalOrderTotal) {
                $distanceKm = 0.0;
                if ($pickupCoords) {
                    $latDiff = deg2rad($pickupCoords['lat'] - $captain->current_lat);
                    $lngDiff = deg2rad($pickupCoords['lng'] - $captain->current_lng);
                    $a = sin($latDiff / 2) ** 2 +
                        cos(deg2rad($captain->current_lat)) * cos(deg2rad($pickupCoords['lat'])) *
                        sin($lngDiff / 2) ** 2;
                    $distanceKm = round(6371 * 2 * asin(sqrt($a)), 2);
                }

                $withinCustodyLimit = $captain->canAcceptOrder($finalOrderTotal);

                return [
                    'id' => $captain->id,
                    'name' => $captain->user->name,
                    'phone' => $captain->user->phone,
                    'plate' => $captain->vehicle_plate,
                    'distance_km' => $distanceKm,
                    'eta_minutes' => max(2, (int) ceil($distanceKm * 3.5)),
                    'current_custody' => (float) $captain->current_cash_custody,
                    'max_limit' => (float) $captain->max_cash_limit,
                    'within_custody_limit' => $withinCustodyLimit,
                ];
            })
            ->sortBy('distance_km')
            ->values()
            ->all();
    }
    // protected function getViewData(): array
    // {
    //     $settings = DispatchSetting::current();

    //     $pendingOrders = Order::with(['subOrders.store', 'address', 'customer'])
    //         ->where('status', OrderStatus::PENDING_DISPATCH->value)
    //         ->latest()
    //         ->get();

    //     $activeOrders = Order::with(['subOrders.store', 'address', 'customer', 'captain.user'])
    //         ->whereIn('status', [
    //             OrderStatus::ASSIGNED->value,
    //             OrderStatus::HEADING_TO_STORE->value,
    //             OrderStatus::ARRIVED_AT_STORE->value,
    //             OrderStatus::ON_THE_WAY->value,
    //         ])
    //         ->latest()
    //         ->get();

    //     $captains = Captain::with('user')->get();
    //     $stores = Store::where('is_open', true)->get();

    //     return [
    //         'dispatchMode' => $settings->dispatch_mode,
    //         'pendingOrders' => $pendingOrders,
    //         'activeOrders' => $activeOrders,
    //         'captains' => $captains,
    //         'stores' => $stores,
    //         'mapPayload' => [
    //             'captains' => $captains->map(fn (Captain $c) => [
    //                 'id' => $c->id,
    //                 'name' => $c->user->name,
    //                 'plate' => $c->vehicle_plate,
    //                 'is_online' => $c->is_online,
    //                 'status' => $c->status->value,
    //                 'status_label' => $c->status->label(),
    //                 'custody' => number_format((float) $c->current_cash_custody, 0),
    //                 'limit' => number_format((float) $c->max_cash_limit, 0),
    //                 'lat' => $c->current_lat,
    //                 'lng' => $c->current_lng,
    //             ])->values(),
    //             'stores' => $stores->map(fn (Store $s) => [
    //                 'id' => $s->id,
    //                 'name' => $s->name,
    //                 'lat' => $s->latitude,
    //                 'lng' => $s->longitude,
    //             ])->values(),
    //         ],
    //     ];
    // }
    protected function getViewData(): array
    {
        // إطلاق أي طلب مجدول حان وقته (قبل الموعد بـ 30 دقيقة) تلقائياً
        Artisan::call('saree:release-scheduled-orders');

        $settings = DispatchSetting::current();

        $pendingOrders = Order::with(['subOrders.store', 'address', 'customer', 'promoCode'])
            ->where('status', OrderStatus::PENDING_DISPATCH->value)
            ->where('is_scheduled_released', true)
            ->latest()
            ->get();

        $upcomingScheduledOrders = Order::with(['subOrders.store', 'address', 'customer'])
            ->where('status', OrderStatus::PENDING_DISPATCH->value)
            ->where('is_scheduled_released', false)
            ->whereNotNull('scheduled_for')
            ->orderBy('scheduled_for', 'asc')
            ->get();

        $activeOrders = Order::with(['subOrders.store', 'address', 'customer', 'captain.user'])
            ->whereIn('status', [
                OrderStatus::ASSIGNED->value,
                OrderStatus::HEADING_TO_STORE->value,
                OrderStatus::ARRIVED_AT_STORE->value,
                OrderStatus::ON_THE_WAY->value,
            ])
            ->latest()
            ->get();

        $captains = Captain::with('user')->get();
        $stores = Store::where('is_open', true)->get();

        return [
            'dispatchMode' => $settings->dispatch_mode,
            'pendingOrders' => $pendingOrders,
            'upcomingScheduledOrders' => $upcomingScheduledOrders,
            'activeOrders' => $activeOrders,
            'captains' => $captains,
            'stores' => $stores,
            'mapPayload' => [
                'captains' => $captains->map(fn (Captain $c) => [
                    'id' => $c->id,
                    'name' => $c->user->name,
                    'plate' => $c->vehicle_plate,
                    'is_online' => $c->is_online,
                    'status' => $c->status->value,
                    'status_label' => $c->status->label(),
                    'custody' => number_format((float) $c->current_cash_custody, 0),
                    'limit' => number_format((float) $c->max_cash_limit, 0),
                    'lat' => $c->current_lat,
                    'lng' => $c->current_lng,
                ])->values(),
                'stores' => $stores->map(fn (Store $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'lat' => $s->latitude,
                    'lng' => $s->longitude,
                ])->values(),
            ],
        ];
    }
}