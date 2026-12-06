<?php

namespace App\Http\Controllers\Api\V1\Captain;

use App\Enums\AssignmentStatus;
use App\Enums\CaptainStatus;
use App\Enums\OrderStatus;
use App\Enums\SubOrderPickupStatus;
use App\Events\FleetTelemetryUpdated;
use App\Events\OrderStepProgressed;
use App\Http\Controllers\Controller;
use App\Models\Captain;
use App\Models\Order;
use App\Models\OrderAssignment;
use App\Models\OrderInvoice;
use App\Models\SubOrder;
use App\Services\Dispatch\DispatchEngine;
use App\Services\Finance\CashCustodyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class CaptainOrderController extends Controller
{
    public function __construct(
        private readonly DispatchEngine $dispatchEngine,
        private readonly CashCustodyService $cashService,
    ) {}

    public function activeOrder(Request $request): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        $pendingOffer = OrderAssignment::with(['order.subOrders.store', 'order.subOrders.items.product', 'order.address', 'order.customer'])
            ->where('captain_id', $captain->id)
            ->where('status', AssignmentStatus::OFFERED->value)
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        $activeOrder = Order::with(['subOrders.store', 'subOrders.items.product', 'address', 'customer'])
            ->where('captain_id', $captain->id)
            ->whereIn('status', [
                OrderStatus::HEADING_TO_STORE->value,
                OrderStatus::ARRIVED_AT_STORE->value,
                OrderStatus::ON_THE_WAY->value,
            ])
            ->first();

        return response()->json([
            'pending_offer' => $pendingOffer,
            'active_order' => $activeOrder,
        ]);
    }

    public function acceptOffer(Request $request, OrderAssignment $assignment): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        if ($assignment->captain_id !== $captain->id) {
            return response()->json(['message' => 'هذا العرض غير مخصص لك.'], 403);
        }

        try {
            $order = DB::transaction(function () use ($assignment, $captain): Order {
                $lockedAssignment = OrderAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();

                if ($lockedAssignment->status !== AssignmentStatus::OFFERED || $lockedAssignment->isExpired()) {
                    throw new RuntimeException('انتهت صلاحية هذا العرض أو تم سحبه.');
                }

                $lockedOrder = Order::whereKey($lockedAssignment->order_id)->lockForUpdate()->firstOrFail();
                $lockedCaptain = Captain::whereKey($captain->id)->lockForUpdate()->firstOrFail();

                if (! $lockedCaptain->canAcceptOrder((float) $lockedOrder->total_cash_to_collect)) {
                    throw new RuntimeException('لا يمكنك قبول الطلب لتجاوز سقف العهدة النقدية أو عدم التوافر.');
                }

                $lockedAssignment->update([
                    'status' => AssignmentStatus::ACCEPTED,
                    'responded_at' => now(),
                ]);

                $lockedCaptain->update([
                    'status' => CaptainStatus::BUSY,
                ]);

                $lockedOrder->update([
                    'captain_id' => $lockedCaptain->id,
                    'status' => OrderStatus::HEADING_TO_STORE,
                ]);

                return $lockedOrder->load(['subOrders.store', 'subOrders.items.product', 'address', 'customer']);
            });

            broadcast(new OrderStepProgressed($order));
            broadcast(new FleetTelemetryUpdated('ORDER_ACCEPTED', [
                'order_id' => $order->id,
                'captain_id' => $captain->id,
            ]));

            return response()->json([
                'message' => 'تم قبول الطلب! توجه إلى المتجر الأول للاستلام.',
                'order' => $order,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function rejectOffer(Request $request, OrderAssignment $assignment): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        if ($assignment->captain_id !== $captain->id) {
            return response()->json(['message' => 'غير مصرح.'], 403);
        }

        $reason = $request->input('reason', 'رفض الكابتن الطلب');
        $this->dispatchEngine->handleTimeoutOrRejection($assignment, $reason, false);

        return response()->json(['message' => 'تم رفض الطلب وإعادته لمحرك التوزيع.']);
    }

    public function arriveAtStore(Request $request, SubOrder $subOrder): JsonResponse
    {
        $captain = $request->user()->captainProfile;
        $order = $subOrder->order;

        if ($order->captain_id !== $captain->id) {
            return response()->json(['message' => 'غير مصرح.'], 403);
        }

        DB::transaction(function () use ($subOrder, $order): void {
            $subOrder->update([
                'pickup_status' => SubOrderPickupStatus::ARRIVED,
                'arrived_at_store_at' => now(),
            ]);

            $order->update([
                'status' => OrderStatus::ARRIVED_AT_STORE,
            ]);
        });

        $order->refresh();
        broadcast(new OrderStepProgressed($order));

        return response()->json([
            'message' => "تم تسجيل وصولك إلى متجر ({$subOrder->store->name}).",
            'order' => $order->load(['subOrders.store', 'subOrders.items.product', 'address', 'customer']),
        ]);
    }

    public function pickupFromStore(Request $request, SubOrder $subOrder): JsonResponse
    {
        $captain = $request->user()->captainProfile;
        $order = $subOrder->order;

        if ($order->captain_id !== $captain->id) {
            return response()->json(['message' => 'غير مصرح.'], 403);
        }

        $allPickedUp = DB::transaction(function () use ($subOrder, $order): bool {
            $subOrder->update([
                'pickup_status' => SubOrderPickupStatus::PICKED_UP,
                'picked_up_at' => now(),
            ]);

            $remainingStores = $order->subOrders()
                ->where('pickup_status', '!=', SubOrderPickupStatus::PICKED_UP->value)
                ->count();

            if ($remainingStores === 0) {
                // اكتمل الاستلام من جميع المتاجر -> بدء التوجه للعميل
                $order->update(['status' => OrderStatus::ON_THE_WAY]);

                return true;
            }

            // يوجد متجر آخر في نفس الطلب -> العودة لحالة التوجه للمتجر التالي
            $order->update(['status' => OrderStatus::HEADING_TO_STORE]);

            return false;
        });

        $order->refresh();
        broadcast(new OrderStepProgressed($order));

        return response()->json([
            'message' => $allPickedUp
                ? 'تم استلام جميع الأصناف! توجه الآن لموقع العميل لتحصيل الكاش.'
                : 'تم الاستلام من هذا المتجر. توجه للمتجر التالي في نفس الطلب.',
            'all_stores_picked_up' => $allPickedUp,
            'order' => $order->load(['subOrders.store', 'subOrders.items.product', 'address', 'customer']),
        ]);
    }

    public function deliverOrder(Request $request, Order $order): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        if ($order->captain_id !== $captain->id) {
            return response()->json(['message' => 'غير مصرح.'], 403);
        }

        if ($order->status !== OrderStatus::ON_THE_WAY) {
            return response()->json(['message' => 'يجب استلام الطلب من كافة المتاجر أولاً قبل تأكيد التسليم.'], 422);
        }

        DB::transaction(function () use ($order, $captain): void {
            $order->update([
                'status' => OrderStatus::DELIVERED,
                'delivered_at' => now(),
            ]);

            $captain->update([
                'status' => CaptainStatus::IDLE,
            ]);

            // إضافة مبلغ الطلب النقدي إلى عهدة الكابتن في دفتر الأستاذ المالي (ACID)
            $this->cashService->recordCodCollection($order, $captain);
        });

        $order->refresh();
        $captain->refresh();

        broadcast(new OrderStepProgressed($order));
        broadcast(new FleetTelemetryUpdated('ORDER_DELIVERED', [
            'order_id' => $order->id,
            'captain_id' => $captain->id,
            'new_cash_custody' => (float) $captain->current_cash_custody,
        ]));

        return response()->json([
            'message' => 'تم تسليم الطلب وتحصيل مبلغ الكاش بنجاح!',
            'collected_cash' => (float) $order->total_cash_to_collect,
            'current_cash_custody' => (float) $captain->current_cash_custody,
            'max_cash_limit' => (float) $captain->max_cash_limit,
        ]);
    }
    public function arriveAtErrandPickup(Request $request, Order $order): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        if ($order->captain_id !== $captain->id || ! $order->isCustomErrand()) {
            return response()->json(['message' => 'غير مصرح أو نوع الطلب غير مطابق.'], 403);
        }

        $order->update(['status' => OrderStatus::ARRIVED_AT_STORE]);
        broadcast(new OrderStepProgressed($order));

        return response()->json([
            'message' => 'تم تسجيل وصولك لمكان تنفيذ المهمة.',
            'order' => $order->load(['address', 'customer', 'invoices']),
        ]);
    }

    public function completeErrandPickup(Request $request, Order $order): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        if ($order->captain_id !== $captain->id || ! $order->isCustomErrand()) {
            return response()->json(['message' => 'غير مصرح أو نوع الطلب غير مطابق.'], 403);
        }

        $order->update(['status' => OrderStatus::ON_THE_WAY]);
        broadcast(new OrderStepProgressed($order));

        return response()->json([
            'message' => 'تم إنجاز المهمة/الاستلام! توجه الآن لتسليم العميل وتحصيل الإجمالي كاش.',
            'order' => $order->load(['address', 'customer', 'invoices']),
        ]);
    }
    /**
     * كتابة أو إضافة فاتورة مفصلة من تطبيق الكابتن أثناء تنفيذ الطلب (قبل التسليم النهائي)
     */
    public function submitInvoice(Request $request, Order $order): JsonResponse
    {
        $captain = $request->user()->captainProfile;

        if (! $captain || $order->captain_id !== $captain->id) {
            return response()->json(['message' => 'غير مصرح لك بإضافة فاتورة لهذا الطلب.'], 403);
        }

        if (in_array($order->status, [OrderStatus::DELIVERED, OrderStatus::CANCELLED], true)) {
            return response()->json(['message' => 'لا يمكن إضافة أو تعديل الفواتير بعد إغلاق الطلب أو تسليمه.'], 422);
        }

        $validated = $request->validate([
            'vendor_name' => ['required', 'string', 'max:255'],
            'vendor_phone' => ['required', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'receipt_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt_image')) {
            $receiptPath = $request->file('receipt_image')->store('invoices/receipts', 'public');
        }

        // يحتفظ النظام بأجرة التوصيل التي حددها مشرف العمليات مسبقاً دون السماح للكابتن بتغييرها
        $deliveryFeeForInvoice = $order->invoices()->exists()
            ? 0.0
            : (float) $order->shared_delivery_fee;
$normalizedItems = collect($validated['items'])->map(fn (array $item) => [
            'item_name' => $item['item_name'],
            'quantity' => (int) $item['quantity'],
            'price' => (float) $item['price'],
        ])->values()->all();
       $invoice = OrderInvoice::create([
            'order_id' => $order->id,
            'created_by' => $request->user()->id,
            'vendor_name' => $validated['vendor_name'],
            'vendor_phone' => $validated['vendor_phone'],
            'items_details' => $normalizedItems,
            'delivery_fee' => $deliveryFeeForInvoice,
            'receipt_image' => $receiptPath,
            'dispute_status' => 'none',
        ]);

        $order->refresh();

        broadcast(new FleetTelemetryUpdated('CAPTAIN_SUBMITTED_INVOICE', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'captain_name' => $request->user()->name,
            'vendor_name' => $invoice->vendor_name,
            'grand_total' => (float) $order->total_cash_to_collect,
        ]));

        return response()->json([
            'message' => 'تم حفظ الفاتورة وإرسال تفاصيلها للعميل وغرفة العمليات بنجاح.',
            'invoice' => $invoice,
            'order' => $order->load(['subOrders.store', 'subOrders.items.product', 'address', 'customer', 'invoices']),
        ], 201);
    }
}