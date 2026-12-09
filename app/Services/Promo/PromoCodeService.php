<?php

namespace App\Services\Promo;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use App\Models\User;
use InvalidArgumentException;

class PromoCodeService
{
    /**
     * التحقق من صلاحية كود الخصم وحساب قيمة الخصم المبدئية
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $cartItems
     * @return array{promo: PromoCode, estimated_discount: float, summary_message: string}
     */
    public function validateForCustomer(string $rawCode, User $customer, array $cartItems = []): array
    {
        $cleanCode = strtoupper(trim($rawCode));
        $promo = PromoCode::with('store')->where('code', $cleanCode)->first();

        if (! $promo || ! $promo->is_active) {
            throw new InvalidArgumentException('كود الخصم غير صحيح أو غير مفعّل حالياً.');
        }

        if ($promo->starts_at && now()->lt($promo->starts_at)) {
            throw new InvalidArgumentException('لم يبدأ موعد تفعيل هذا الكوبون بعد.');
        }

        if ($promo->expires_at && now()->gt($promo->expires_at)) {
            throw new InvalidArgumentException('عذراً، انتهت صلاحية هذا الكوبون.');
        }

        if ($promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit) {
            throw new InvalidArgumentException('تم استنفاد الحد الأقصى لاستخدام هذا الكوبون.');
        }

        $userUsages = PromoCodeUsage::where('promo_code_id', $promo->id)
            ->where('user_id', $customer->id)
            ->count();

        if ($userUsages >= $promo->per_user_limit) {
            throw new InvalidArgumentException('لقد استخدمت هذا الكوبون الحد الأقصى المسموح به.');
        }

        if ($promo->first_order_only) {
            $hasPreviousOrder = Order::where('customer_id', $customer->id)
                ->where('status', '!=', OrderStatus::CANCELLED->value)
                ->exists();

            if ($hasPreviousOrder) {
                throw new InvalidArgumentException('هذا الكوبون مخصص لأول طلب فقط.');
            }
        }

        // حساب قيمة الأصناف والتحقق من شرط المتجر المحدد والحد الأدنى للطلب
        $itemsTotal = 0.0;
        $targetStoreSubtotal = 0.0;

        if (! empty($cartItems)) {
            $productIds = collect($cartItems)->pluck('product_id')->unique();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($cartItems as $item) {
                $product = $products->get($item['product_id']);
                if (! $product) {
                    continue;
                }
                $lineTotal = (float) $product->price * (int) $item['quantity'];
                $itemsTotal += $lineTotal;

                if ($promo->store_id !== null && (int) $product->store_id === (int) $promo->store_id) {
                    $targetStoreSubtotal += $lineTotal;
                }
            }
        }

        if ($promo->store_id !== null && ! empty($cartItems) && $targetStoreSubtotal <= 0) {
            $storeName = $promo->store?->name ?? 'المتجر المحدد';
            throw new InvalidArgumentException("هذا الكوبون مخصص للطلب من ({$storeName}) فقط.");
        }

        if ((float) $promo->min_order_amount > 0 && $itemsTotal < (float) $promo->min_order_amount) {
            $minFormatted = number_format((float) $promo->min_order_amount, 0);
            throw new InvalidArgumentException("الحد الأدنى للطلب لتفعيل الكوبون هو {$minFormatted} ل.س.");
        }

        if ($promo->discount_target === 'items_total') {
            $base = $promo->store_id !== null ? $targetStoreSubtotal : $itemsTotal;
            $discount = $promo->calculateDiscountAmount($base);
            $formatted = number_format($discount, 0);

            return [
                'promo' => $promo,
                'estimated_discount' => $discount,
                'summary_message' => "تم تطبيق الكوبون ({$promo->code}): خصم {$formatted} ل.س من قيمة الأصناف.",
            ];
        }

        // خصم على أجرة التوصيل (يُحسب بدقة فور تحديد أجرة التوصيل من العمليات)
        $desc = $promo->discount_type === 'percentage'
            ? ('خصم ' . (int) $promo->discount_value . '% على أجرة التوصيل')
            : ('خصم ' . number_format((float) $promo->discount_value, 0) . ' ل.س من أجرة التوصيل');

        return [
            'promo' => $promo,
            'estimated_discount' => 0.0,
            'summary_message' => "تم تفعيل الكوبون ({$promo->code}): {$desc} عند تسعير الرحلة.",
        ];
    }

    /**
     * تثبيت استخدام الكوبون عند إنشاء الطلب
     */
    public function recordUsage(PromoCode $promo, User $customer, Order $order, float $discountApplied): void
    {
        PromoCodeUsage::create([
            'promo_code_id' => $promo->id,
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'discount_applied' => $discountApplied,
        ]);

        $promo->increment('used_count');
    }

    /**
     * حساب خصم أجرة التوصيل لحظة إسناد الطلب للكابتن في غرفة العمليات
     */
    public function applyDeliveryDiscountOnDispatch(Order $order, float $deliveryFee): float
    {
        $promo = $order->promoCode;
        if (! $promo || $promo->discount_target !== 'delivery_fee') {
            return (float) $order->discount_amount;
        }

        $discount = $promo->calculateDiscountAmount($deliveryFee);

        PromoCodeUsage::where('order_id', $order->id)
            ->where('promo_code_id', $promo->id)
            ->update(['discount_applied' => $discount]);

        return $discount;
    }
}