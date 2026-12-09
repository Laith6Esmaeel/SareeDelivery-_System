<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Enums\DispatchMode;
use App\Http\Controllers\Controller;
use App\Models\DispatchSetting;
use App\Models\Order;
use App\Services\Dispatch\DispatchEngine;
use App\Services\Order\MultiStoreOrderService;
use App\Services\Promo\PromoCodeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CustomerOrderController extends Controller
{
    public function __construct(
        private readonly MultiStoreOrderService $orderService,
        private readonly DispatchEngine $dispatchEngine,
        private readonly PromoCodeService $promoService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['subOrders.store', 'subOrders.items.product', 'address', 'captain.user', 'invoices'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'orders' => $orders,
        ]);
    }

    /**
     * التحقق المسبق من صلاحية كود الخصم قبل تأكيد الطلب
     */
    public function validatePromoCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->promoService->validateForCustomer(
                rawCode: $validated['code'],
                customer: $request->user(),
                cartItems: $validated['items'] ?? []
            );

            return response()->json([
                'valid' => true,
                'code' => $result['promo']->code,
                'title' => $result['promo']->title,
                'discount_target' => $result['promo']->discount_target,
                'estimated_discount' => $result['estimated_discount'],
                'message' => $result['summary_message'],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'valid' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
            'cash_note' => ['nullable', 'string', 'max:255'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'scheduled_for' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.item_note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $scheduledAt = ! empty($validated['scheduled_for'])
                ? Carbon::parse($validated['scheduled_for'])
                : null;

            $order = $this->orderService->createOrder(
                customer: $request->user(),
                addressId: (int) $validated['address_id'],
                cartItems: $validated['items'],
                cashNote: $validated['cash_note'] ?? null,
                promoCode: $validated['promo_code'] ?? null,
                scheduledFor: $scheduledAt
            );

            if ($order->is_scheduled_released && DispatchSetting::current()->dispatch_mode === DispatchMode::AUTO_SMART) {
                $this->dispatchEngine->dispatch($order);
                $order->refresh()->load(['subOrders.store', 'subOrders.items.product', 'address', 'captain.user', 'invoices']);
            }

            return response()->json([
                'message' => $order->is_scheduled_released
                    ? 'تم إنشاء طلبك بنجاح!'
                    : 'تمت جدولة طلبك بنجاح! سيظهر لغرفة العمليات قبل الموعد بـ 30 دقيقة.',
                'order' => $order,
            ], 201);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function track(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['message' => 'غير مصرح لك بعرض هذا الطلب.'], 403);
        }

        $order->load(['subOrders.store', 'subOrders.items.product', 'address', 'captain.user', 'invoices']);

        return response()->json([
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
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'promo_code_str' => $order->promo_code_str,
                'items_total_amount' => (float) $order->items_total_amount,
                'shared_delivery_fee' => (float) $order->shared_delivery_fee,
                'discount_amount' => (float) $order->discount_amount,
                'total_cash_to_collect' => (float) $order->total_cash_to_collect,
                'cash_note' => $order->cash_note,
                'scheduled_for' => $order->scheduled_for?->toIso8601String(),
                'address' => $order->address,
                'sub_orders' => $order->subOrders,
                'invoices' => $order->invoices,
                'captain' => $order->captain ? [
                    'id' => $order->captain->id,
                    'name' => $order->captain->user->name,
                    'phone' => $order->captain->user->phone,
                    'vehicle_plate' => $order->captain->vehicle_plate,
                    'vehicle_model' => $order->captain->vehicle_model,
                    'latitude' => $order->captain->current_lat,
                    'longitude' => $order->captain->current_lng,
                ] : null,
            ],
        ]);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        try {
            $cancelledOrder = $this->orderService->cancelByCustomer($order, $request->user());

            return response()->json([
                'message' => 'تم إلغاء الطلب بنجاح.',
                'order' => $cancelledOrder,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
// namespace App\Http\Controllers\Api\V1\Customer;

// use App\Http\Controllers\Controller;
// use App\Models\Order;
// use App\Services\Order\MultiStoreOrderService;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Throwable;

// class CustomerOrderController extends Controller
// {
//     public function __construct(
//         private readonly MultiStoreOrderService $orderService
//     ) {}

//     public function index(Request $request): JsonResponse
//     {
//         $orders = $request->user()
//             ->orders()
//             ->with(['subOrders.store', 'subOrders.items.product', 'captain.user', 'address','invoices'])
//             ->latest()
//             ->get();

//         return response()->json(['orders' => $orders]);
//     }

//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
//             'cash_note' => ['nullable', 'string', 'max:255'],
//             'items' => ['required', 'array', 'min:1'],
//             'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
//             'items.*.quantity' => ['required', 'integer', 'min:1'],
//             'items.*.item_note' => ['nullable', 'string', 'max:255'],
//         ]);

//         try {
//             $order = $this->orderService->createOrder(
//                 customer: $request->user(),
//                 addressId: (int) $validated['address_id'],
//                 cartItems: $validated['items'],
//                 cashNote: $validated['cash_note'] ?? null
//             );

//             return response()->json([
//                 'message' => 'تم إرسال طلبك بنجاح! الدفع نقداً عند الاستلام.',
//                 'order' => $order,
//             ], 201);
//         } catch (Throwable $e) {
//             return response()->json(['message' => $e->getMessage()], 422);
//         }
//     }

//     public function track(Request $request, Order $order): JsonResponse
//     {
//         if ($order->customer_id !== $request->user()->id) {
//             return response()->json(['message' => 'غير مصرح لك بعرض هذا الطلب.'], 403);
//         }

//         $order->load(['subOrders.store', 'subOrders.items.product', 'captain.user', 'address','invoices']);

//         return response()->json([
//             'order' => $order,
//             'status_label' => $order->status->label(),
//             'can_cancel' => $order->status->isCancellableByCustomer(),
//         ]);
//     }

//     public function cancel(Request $request, Order $order): JsonResponse
//     {
//         try {
//             $cancelled = $this->orderService->cancelByCustomer($order, $request->user());

//             return response()->json([
//                 'message' => 'تم إلغاء الطلب بنجاح.',
//                 'order' => $cancelled,
//             ]);
//         } catch (Throwable $e) {
//             return response()->json(['message' => $e->getMessage()], 422);
//         }
//     }
// }