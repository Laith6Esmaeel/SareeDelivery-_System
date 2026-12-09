<?php
namespace App\Services\Order;

use App\Enums\AssignmentStatus;
use App\Enums\CaptainStatus;
use App\Enums\OrderStatus;
use App\Enums\SubOrderPickupStatus;
use App\Events\FleetTelemetryUpdated;
use App\Events\OrderStepProgressed;
use App\Models\Captain;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Services\Promo\PromoCodeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class MultiStoreOrderService
{
    /**
     * إنشاء طلب متعدد المتاجر مع دعم أكواد الخصم والجدولة الزمنية
     *
     * @param  array<int, array{product_id: int, quantity: int, item_note?: string|null}>  $cartItems
     */
    public function createOrder(
        User $customer,
        int $addressId,
        array $cartItems,
        ?string $cashNote = null,
        ?string $promoCode = null,
        ?Carbon $scheduledFor = null
    ): Order {
        if (empty($cartItems)) {
            throw new InvalidArgumentException('سلة المشتريات فارغة.');
        }

        if ($scheduledFor !== null && $scheduledFor->lt(now()->subMinutes(2))) {
            throw new InvalidArgumentException('لا يمكن جدولة الطلب في وقت ماضٍ.');
        }

        $address = CustomerAddress::where('user_id', $customer->id)->findOrFail($addressId);

        $productIds = collect($cartItems)->pluck('product_id')->unique()->values();
        $products = Product::with('store')
            ->whereIn('id', $productIds)
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $productIds->count()) {
            throw new InvalidArgumentException('بعض الأصناف المختارة غير متوفرة حالياً.');
        }

        $groupedByStore = collect($cartItems)->groupBy(function (array $item) use ($products) {
            $product = $products->get($item['product_id']);
            if (! $product->store->is_open) {
                throw new RuntimeException("المتجر ({$product->store->name}) مغلق حالياً.");
            }

            return $product->store_id;
        });

        $sortedStoreIds = $this->optimizeStorePickupSequence($groupedByStore->keys()->all(), $address);

        $promoService = app(PromoCodeService::class);
        $promoValidation = null;
        if ($promoCode !== null && trim($promoCode) !== '') {
            $promoValidation = $promoService->validateForCustomer($promoCode, $customer, $cartItems);
        }

        // يظهر الطلب في غرفة العمليات فوراً إذا كان فورياً أو متبقياً لموعده 30 دقيقة أو أقل
        $isReleased = $scheduledFor === null || $scheduledFor->lte(now()->addMinutes(30));

        $order = DB::transaction(function () use (
            $customer,
            $address,
            $groupedByStore,
            $sortedStoreIds,
            $products,
            $cashNote,
            $promoValidation,
            $promoService,
            $scheduledFor,
            $isReleased
        ): Order {
            $itemsTotal = 0.0;

            foreach ($groupedByStore as $storeItems) {
                foreach ($storeItems as $item) {
                    $product = $products->get($item['product_id']);
                    $itemsTotal += (float) $product->price * (int) $item['quantity'];
                }
            }

            $promo = $promoValidation['promo'] ?? null;
            $initialDiscount = $promoValidation['estimated_discount'] ?? 0.0;
            $initialTotalCash = max(0.0, round($itemsTotal - $initialDiscount, 2));

            $createdOrder = Order::create([
                'order_number' => 'SR-' . strtoupper(Str::random(6)),
                'customer_id' => $customer->id,
                'address_id' => $address->id,
                'status' => OrderStatus::PENDING_DISPATCH,
                'payment_method' => 'COD',
                'promo_code_id' => $promo?->id,
                'promo_code_str' => $promo?->code,
                'items_total_amount' => $itemsTotal,
                'shared_delivery_fee' => 0.00,
                'discount_amount' => $initialDiscount,
                'total_cash_to_collect' => $initialTotalCash,
                'cash_note' => $cashNote,
                'scheduled_for' => $scheduledFor,
                'is_scheduled_released' => $isReleased,
            ]);

            if ($promo) {
                $promoService->recordUsage($promo, $customer, $createdOrder, $initialDiscount);
            }

            foreach ($sortedStoreIds as $index => $storeId) {
                $storeItems = $groupedByStore->get($storeId);
                $storeSubtotal = 0.0;

                foreach ($storeItems as $item) {
                    $product = $products->get($item['product_id']);
                    $storeSubtotal += (float) $product->price * (int) $item['quantity'];
                }

                $subOrder = SubOrder::create([
                    'order_id' => $createdOrder->id,
                    'store_id' => $storeId,
                    'pickup_sequence' => $index + 1,
                    'pickup_status' => SubOrderPickupStatus::PENDING,
                    'store_subtotal' => $storeSubtotal,
                ]);

                foreach ($storeItems as $item) {
                    $product = $products->get($item['product_id']);
                    OrderItem::create([
                        'sub_order_id' => $subOrder->id,
                        'product_id' => $product->id,
                        'quantity' => (int) $item['quantity'],
                        'unit_price' => $product->price,
                        'item_note' => $item['item_note'] ?? null,
                    ]);
                }
            }

            return $createdOrder->load(['subOrders.store', 'subOrders.items.product', 'address', 'invoices']);
        });

        if ($isReleased) {
            broadcast(new FleetTelemetryUpdated('NEW_ORDER_CREATED', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'stores_count' => $order->subOrders->count(),
                'items_total' => (float) $order->items_total_amount,
            ]));
        }

        return $order;
    }

    public function cancelByCustomer(Order $order, User $customer): Order
    {
        if ($order->customer_id !== $customer->id) {
            throw new RuntimeException('غير مصرح لك بإلغاء هذا الطلب.');
        }

        if (! $order->status->isCancellableByCustomer()) {
            throw new RuntimeException('لا يمكن إلغاء الطلب بعد بدء مرحلة الاستلام من المتجر (BR-07).');
        }

        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->status->isCancellableByCustomer()) {
                throw new RuntimeException('تغيرت حالة الطلب ولا يمكن إلغاؤه الآن.');
            }

            $lockedOrder->assignments()
                ->where('status', AssignmentStatus::OFFERED->value)
                ->update([
                    'status' => AssignmentStatus::REVOKED->value,
                    'responded_at' => now(),
                    'rejection_reason' => 'ألغى العميل الطلب',
                ]);

            if ($lockedOrder->captain_id !== null) {
                Captain::whereKey($lockedOrder->captain_id)->update([
                    'status' => CaptainStatus::IDLE,
                ]);
            }

            $lockedOrder->update([
                'status' => OrderStatus::CANCELLED,
            ]);

            broadcast(new OrderStepProgressed($lockedOrder));
            broadcast(new FleetTelemetryUpdated('ORDER_CANCELLED', [
                'order_id' => $lockedOrder->id,
                'order_number' => $lockedOrder->order_number,
            ]));

            return $lockedOrder;
        });
    }

    /**
     * @param  array<int, int>  $storeIds
     * @return array<int, int>
     */
    private function optimizeStorePickupSequence(array $storeIds, CustomerAddress $address): array
    {
        if (count($storeIds) <= 1) {
            return $storeIds;
        }

        $stores = Store::whereIn('id', $storeIds)->get();

        return $stores
            ->sortByDesc(function ($store) use ($address) {
                return hypot(
                    (float) $store->latitude - (float) $address->latitude,
                    (float) $store->longitude - (float) $address->longitude
                );
            })
            ->pluck('id')
            ->values()
            ->all();
    }
}
// namespace App\Services\Order;

// use App\Enums\AssignmentStatus;
// use App\Enums\CaptainStatus;
// use App\Enums\OrderStatus;
// use App\Enums\SubOrderPickupStatus;
// use App\Events\FleetTelemetryUpdated;
// use App\Events\OrderStepProgressed;
// use App\Models\Captain;
// use App\Models\CustomerAddress;
// use App\Models\Order;
// use App\Models\OrderItem;
// use App\Models\Product;
// use App\Models\Store;
// use App\Models\SubOrder;
// use App\Models\User;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Str;
// use InvalidArgumentException;
// use RuntimeException;

// class MultiStoreOrderService
// {
//     /**
//      * إنشاء طلب متعدد المتاجر بنظام الدفع كاش (تُحدد أجرة التوصيل لاحقاً عند إسناد الطلب للكابتن)
//      *
//      * @param  array<int, array{product_id: int, quantity: int, item_note?: string|null}>  $cartItems
//      */
//     public function createOrder(
//         User $customer,
//         int $addressId,
//         array $cartItems,
//         ?string $cashNote = null
//     ): Order {
//         if (empty($cartItems)) {
//             throw new InvalidArgumentException('سلة المشتريات فارغة.');
//         }

//         $address = CustomerAddress::where('user_id', $customer->id)->findOrFail($addressId);

//         $productIds = collect($cartItems)->pluck('product_id')->unique()->values();$products = Product::with('store')
//             ->whereIn('id', $productIds)
//             ->where('is_available', true)
//             ->get()
//             ->keyBy('id');

//         if ($products->count() !==$productIds->count()) {
//             throw new InvalidArgumentException('بعض الأصناف المختارة غير متوفرة حالياً.');
//         }

//         $groupedByStore = collect($cartItems)->groupBy(function (array$item) use ($products) {$product = $products->get($item['product_id']);
//             if (! $product->store->is_open) {
//                 throw new RuntimeException("المتجر ({$product->store->name}) مغلق حالياً.");
//             }

//             return $product->store_id;
//         });

//         $sortedStoreIds =$this->optimizeStorePickupSequence($groupedByStore->keys()->all(),$address);

//         $order = DB::transaction(function () use (
//             $customer,$address,
//             $groupedByStore,$sortedStoreIds,
//             $products,$cashNote
//         ): Order {
//             $itemsTotal = 0.0;

//             foreach ($groupedByStore as$storeItems) {
//                 foreach ($storeItems as$item) {
//                     $product =$products->get($item['product_id']);$itemsTotal += (float) $product->price * (int)$item['quantity'];
//                 }
//             }

//             // أجرة التوصيل تبدأ بـ 0 ويحددها مشرف العمليات لحظة إسناد الطلب للكابتن
//             $initialDeliveryFee = 0.00;
//             $initialTotalCash = $itemsTotal +$initialDeliveryFee;

//             $createdOrder = Order::create([
//                 'order_number' => 'SR-' . strtoupper(Str::random(6)),
//                 'customer_id' => $customer->id,
//                 'address_id' => $address->id,
//                 'status' => OrderStatus::PENDING_DISPATCH,
//                 'payment_method' => 'COD',
//                 'items_total_amount' => $itemsTotal,
//                 'shared_delivery_fee' => $initialDeliveryFee,
//                 'total_cash_to_collect' => $initialTotalCash,
//                 'cash_note' => $cashNote,
//             ]);

//             foreach ($sortedStoreIds as $index =>$storeId) {
//                 $storeItems =$groupedByStore->get($storeId);$storeSubtotal = 0.0;

//                 foreach ($storeItems as$item) {
//                     $product =$products->get($item['product_id']);$storeSubtotal += (float) $product->price * (int)$item['quantity'];
//                 }

//                 $subOrder = SubOrder::create([
//                     'order_id' => $createdOrder->id,
//                     'store_id' => $storeId,
//                     'pickup_sequence' => $index + 1,
//                     'pickup_status' => SubOrderPickupStatus::PENDING,
//                     'store_subtotal' => $storeSubtotal,
//                 ]);

//                 foreach ($storeItems as $item) {$product = $products->get($item['product_id']);
//                     OrderItem::create([
//                         'sub_order_id' => $subOrder->id,
//                         'product_id' => $product->id,
//                         'quantity' => (int) $item['quantity'],
//                         'unit_price' => $product->price,
//                         'item_note' => $item['item_note'] ?? null,
//                     ]);
//                 }
//             }

//             return $createdOrder->load(['subOrders.store', 'subOrders.items.product', 'address']);
//         });

//         broadcast(new FleetTelemetryUpdated('NEW_ORDER_CREATED', [
//             'order_id' => $order->id,
//             'order_number' => $order->order_number,
//             'stores_count' => $order->subOrders->count(),
//             'items_total' => (float) $order->items_total_amount,
//         ]));

//         return $order;
//     }

//     /**
//      * إلغاء الطلب من طرف العميل وفق القاعدة الصارمة BR-07
//      */
//     public function cancelByCustomer(Order $order, User$customer): Order
//     {
//         if ($order->customer_id !==$customer->id) {
//             throw new RuntimeException('غير مصرح لك بإلغاء هذا الطلب.');
//         }

//         if (! $order->status->isCancellableByCustomer()) {
//             throw new RuntimeException('لا يمكن إلغاء الطلب بعد بدء مرحلة الاستلام من المتجر (BR-07).');
//         }

//         return DB::transaction(function () use ($order): Order {
//             $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

//             if (! $lockedOrder->status->isCancellableByCustomer()) {
//                 throw new RuntimeException('تغيرت حالة الطلب ولا يمكن إلغاؤه الآن.');
//             }

//             $lockedOrder->assignments()
//                 ->where('status', AssignmentStatus::OFFERED->value)
//                 ->update([
//                     'status' => AssignmentStatus::REVOKED->value,
//                     'responded_at' => now(),
//                     'rejection_reason' => 'ألغى العميل الطلب',
//                 ]);

//             if ($lockedOrder->captain_id !== null) {
//                 Captain::whereKey($lockedOrder->captain_id)->update([
//                     'status' => CaptainStatus::IDLE,
//                 ]);
//             }

//             $lockedOrder->update([
//                 'status' => OrderStatus::CANCELLED,
//             ]);

//             broadcast(new OrderStepProgressed($lockedOrder));
//             broadcast(new FleetTelemetryUpdated('ORDER_CANCELLED', [
//                 'order_id' => $lockedOrder->id,
//                 'order_number' => $lockedOrder->order_number,
//             ]));

//             return $lockedOrder;
//         });
//     }

//     /**
//      * @param  array<int, int>  $storeIds
//      * @return array<int, int>
//      */
//     private function optimizeStorePickupSequence(array $storeIds, CustomerAddress$address): array
//     {
//         if (count($storeIds) <= 1) {
//             return $storeIds;
//         }

//         $stores = Store::whereIn('id',$storeIds)->get();

//         return $stores
//             ->sortByDesc(function ($store) use ($address) {
//                 return hypot(
//                     (float) $store->latitude - (float)$address->latitude,
//                     (float) $store->longitude - (float)$address->longitude
//                 );
//             })
//             ->pluck('id')
//             ->values()
//             ->all();
//     }
// }