<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Enums\OrderStatus;
use App\Events\FleetTelemetryUpdated;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ErrandAndInvoiceController extends Controller
{
    /**
     * جلب الإعلانات الفعالة لعرضها في الواجهة الرئيسية لتطبيق العميل
     */
    public function announcements(): JsonResponse
    {
        $announcements = Announcement::visible()
            ->latest()
            ->get();

        return response()->json([
            'announcements' => $announcements,
        ]);
    }

    /**
     * إنشاء طلب خاص / مهمة توصيل خارجية من تطبيق العميل (غاز، مخبر، خياط، دفع فاتورة، استلام طرد...)
     */
    // public function storeErrand(Request $request): JsonResponse
    // {
    //     $validated = $request->validate([
    //         'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
    //         'errand_category' => ['required', 'string', 'max:100'],
    //         'errand_description' => ['required', 'string', 'max:2000'],
    //         'pickup_address' => ['nullable', 'string', 'max:255'],
    //         'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90'],
    //         'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180'],
    //         'requires_cash_advance' => ['nullable', 'boolean'],
    //         'cash_note' => ['nullable', 'string', 'max:255'],
    //         'errand_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
    //     ]);

    //     $address = CustomerAddress::where('user_id', $request->user()->id)
    //         ->findOrFail((int) $validated['address_id']);

    //     $attachmentPath = null;
    //     if ($request->hasFile('errand_attachment')) {
    //         $attachmentPath = $request->file('errand_attachment')->store('errands/attachments', 'public');
    //     }

    //     $order = Order::create([
    //         'order_number' => 'SR-' . strtoupper(Str::random(6)),
    //         'order_type' => 'custom_errand',
    //         'errand_category' => $validated['errand_category'],
    //         'errand_description' => $validated['errand_description'],
    //         'errand_attachment' => $attachmentPath,
    //         'pickup_address' => $validated['pickup_address'] ?? null,
    //         'pickup_latitude' => $validated['pickup_latitude'] ?? null,
    //         'pickup_longitude' => $validated['pickup_longitude'] ?? null,
    //         'requires_cash_advance' => (bool) ($validated['requires_cash_advance'] ?? false),
    //         'customer_id' => $request->user()->id,
    //         'address_id' => $address->id,
    //         'status' => OrderStatus::PENDING_DISPATCH,
    //         'payment_method' => 'COD',
    //         'items_total_amount' => 0,
    //         'shared_delivery_fee' => 0,
    //         'total_cash_to_collect' => 0,
    //         'cash_note' => $validated['cash_note'] ?? null,
    //     ]);

    //     $order->load(['address', 'invoices']);

    //     broadcast(new FleetTelemetryUpdated('NEW_ERRAND_CREATED', [
    //         'order_id' => $order->id,
    //         'order_number' => $order->order_number,
    //         'errand_category' => $order->errand_category,
    //     ]));

    //     return response()->json([
    //         'message' => 'تم إرسال طلبك الخاص بنجاح! سيقوم فريق العمليات بتحديد أجرة التوصيل وإسناده لأقرب كابتن.',
    //         'order' => $order,
    //     ], 201);
    // }
public function storeErrand(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
            'errand_category' => ['required', 'string', 'max:100'],
            'errand_description' => ['required', 'string', 'max:2000'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'requires_cash_advance' => ['nullable', 'boolean'],
            'cash_note' => ['nullable', 'string', 'max:255'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'scheduled_for' => ['nullable', 'date'],
            'errand_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $address = CustomerAddress::where('user_id', $request->user()->id)
            ->findOrFail((int) $validated['address_id']);

        $promoValidation = null;
        $promoService = app(\App\Services\Promo\PromoCodeService::class);
        if (! empty($validated['promo_code'])) {
            $promoValidation = $promoService->validateForCustomer($validated['promo_code'], $request->user());
        }

        $scheduledAt = ! empty($validated['scheduled_for'])
            ? \Carbon\Carbon::parse($validated['scheduled_for'])
            : null;
        $isReleased = $scheduledAt === null || $scheduledAt->lte(now()->addMinutes(30));

        $attachmentPath = null;
        if ($request->hasFile('errand_attachment')) {
            $attachmentPath = $request->file('errand_attachment')->store('errands/attachments', 'public');
        }

        $promo = $promoValidation['promo'] ?? null;

        $order = Order::create([
            'order_number' => 'SR-' . strtoupper(Str::random(6)),
            'order_type' => 'custom_errand',
            'errand_category' => $validated['errand_category'],
            'errand_description' => $validated['errand_description'],
            'errand_attachment' => $attachmentPath,
            'pickup_address' => $validated['pickup_address'] ?? null,
            'pickup_latitude' => $validated['pickup_latitude'] ?? null,
            'pickup_longitude' => $validated['pickup_longitude'] ?? null,
            'requires_cash_advance' => (bool) ($validated['requires_cash_advance'] ?? false),
            'customer_id' => $request->user()->id,
            'address_id' => $address->id,
            'status' => OrderStatus::PENDING_DISPATCH,
            'payment_method' => 'COD',
            'promo_code_id' => $promo?->id,
            'promo_code_str' => $promo?->code,
            'items_total_amount' => 0,
            'shared_delivery_fee' => 0,
            'discount_amount' => 0,
            'total_cash_to_collect' => 0,
            'cash_note' => $validated['cash_note'] ?? null,
            'scheduled_for' => $scheduledAt,
            'is_scheduled_released' => $isReleased,
        ]);

        if ($promo) {
            $promoService->recordUsage($promo, $request->user(), $order, 0.0);
        }

        $order->load(['address', 'invoices']);

        if ($isReleased) {
            broadcast(new FleetTelemetryUpdated('NEW_ERRAND_CREATED', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'errand_category' => $order->errand_category,
            ]));
        }

        return response()->json([
            'message' => $isReleased
                ? 'تم إرسال طلبك الخاص بنجاح!'
                : 'تمت جدولة طلبك الخاص بنجاح! سيظهر لغرفة العمليات قبل الموعد بـ 30 دقيقة.',
            'order' => $order,
        ], 201);
    }
    /**
     * اعتراض الزبون وطلب تدقيق من الإدارة على فاتورة مفصلة
     */
    public function disputeInvoice(Request $request, Order $order, OrderInvoice $invoice): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id || $invoice->order_id !== $order->id) {
            return response()->json(['message' => 'غير مصرح لك بالوصول لهذه الفاتورة.'], 403);
        }

        $validated = $request->validate([
            'dispute_notes' => ['required', 'string', 'max:1000'],
        ]);

        $invoice->update([
            'dispute_status' => 'under_review',
            'dispute_notes' => $validated['dispute_notes'],
        ]);

        broadcast(new FleetTelemetryUpdated('INVOICE_DISPUTE_OPENED', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'invoice_id' => $invoice->id,
            'vendor_name' => $invoice->vendor_name,
        ]));

        return response()->json([
            'message' => 'تم إرسال طلب التدقيق لإدارة سريع بنجاح. سنتواصل مع مكان الشراء ونحل المشكلة بما يرضيك.',
            'invoice' => $invoice->fresh(),
        ]);
    }
}