<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\MultiStoreOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CustomerOrderController extends Controller
{
    public function __construct(
        private readonly MultiStoreOrderService $orderService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with(['subOrders.store', 'subOrders.items.product', 'captain.user', 'address','invoices'])
            ->latest()
            ->get();

        return response()->json(['orders' => $orders]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
            'cash_note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.item_note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $order = $this->orderService->createOrder(
                customer: $request->user(),
                addressId: (int) $validated['address_id'],
                cartItems: $validated['items'],
                cashNote: $validated['cash_note'] ?? null
            );

            return response()->json([
                'message' => 'تم إرسال طلبك بنجاح! الدفع نقداً عند الاستلام.',
                'order' => $order,
            ], 201);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function track(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['message' => 'غير مصرح لك بعرض هذا الطلب.'], 403);
        }

        $order->load(['subOrders.store', 'subOrders.items.product', 'captain.user', 'address','invoices']);

        return response()->json([
            'order' => $order,
            'status_label' => $order->status->label(),
            'can_cancel' => $order->status->isCancellableByCustomer(),
        ]);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        try {
            $cancelled = $this->orderService->cancelByCustomer($order, $request->user());

            return response()->json([
                'message' => 'تم إلغاء الطلب بنجاح.',
                'order' => $cancelled,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}