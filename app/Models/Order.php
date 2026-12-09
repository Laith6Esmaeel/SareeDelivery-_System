<?php
namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'order_type',
        'errand_category',
        'errand_description',
        'errand_attachment',
        'pickup_address',
        'pickup_latitude',
        'pickup_longitude',
        'requires_cash_advance',
        'customer_id',
        'address_id',
        'captain_id',
        'status',
        'payment_method',
        'promo_code_id',
        'promo_code_str',
        'items_total_amount',
        'shared_delivery_fee',
        'discount_amount',
        'total_cash_to_collect',
        'cash_note',
        'scheduled_for',
        'is_scheduled_released',
        'delivered_at',
    ];

    protected $appends = ['errand_attachment_url', 'order_type_label'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'items_total_amount' => 'decimal:2',
            'shared_delivery_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_cash_to_collect' => 'decimal:2',
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
            'scheduled_for' => 'datetime',
            'is_scheduled_released' => 'boolean',
            'delivered_at' => 'datetime',
            'requires_cash_advance' => 'boolean',
        ];
    }

    public function isCustomErrand(): bool
    {
        return $this->order_type === 'custom_errand';
    }

    public function isWaitingForSchedule(): bool
    {
        return $this->scheduled_for !== null && !$this->is_scheduled_released;
    }

    public function getOrderTypeLabelAttribute(): string
    {
        return $this->isCustomErrand()
            ? ('طلب خاص' . ($this->errand_category ? " ({$this->errand_category})" : ''))
            : 'طلب من المتاجر';
    }

    public function getErrandAttachmentUrlAttribute(): ?string
    {
        return $this->errand_attachment ? asset('storage/' . $this->errand_attachment) : null;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function getFirstPickupCoordinates(): ?array
    {
        if (! $this->isCustomErrand()) {
            $firstStore =$this->subOrders()->with('store')->orderBy('pickup_sequence')->first()?->store;
            if ($firstStore) {
                return ['lat' => (float) $firstStore->latitude, 'lng' => (float)$firstStore->longitude];
            }
        }

        if ($this->pickup_latitude !== null &&$this->pickup_longitude !== null) {
            return ['lat' => (float) $this->pickup_latitude, 'lng' => (float)$this->pickup_longitude];
        }

        if ($this->address) {
            return ['lat' => (float) $this->address->latitude, 'lng' => (float)$this->address->longitude];
        }

        return null;
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(OrderInvoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class, 'address_id');
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class, 'captain_id');
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class, 'order_id')->orderBy('pickup_sequence');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(OrderAssignment::class, 'order_id');
    }
}
// namespace App\Models;

// use App\Enums\OrderStatus;
// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;
// use Illuminate\Database\Eloquent\Relations\HasMany;

// class Order extends Model
// {
//     protected $fillable = [
//         'order_number',
//         'order_type',
//         'errand_category',
//         'errand_description',
//         'errand_attachment',
//         'pickup_address',
//         'pickup_latitude',
//         'pickup_longitude',
//         'requires_cash_advance',
//         'customer_id',
//         'address_id',
//         'captain_id',
//         'status',
//         'payment_method',
//         'items_total_amount',
//         'shared_delivery_fee',
//         'total_cash_to_collect',
//         'cash_note',
//         'delivered_at',
//     ];

//     protected $appends = ['errand_attachment_url', 'order_type_label'];

//     protected function casts(): array
//     {
//         return [
//             'status' => OrderStatus::class,
//             'items_total_amount' => 'decimal:2',
//             'shared_delivery_fee' => 'decimal:2',
//             'total_cash_to_collect' => 'decimal:2',
//             'pickup_latitude' => 'float',
//             'pickup_longitude' => 'float',
//             'delivered_at' => 'datetime',
//             'requires_cash_advance' => 'boolean',
//         ];
//     }

//     public function isCustomErrand(): bool
//     {
//         return $this->order_type === 'custom_errand';
//     }

//     public function getOrderTypeLabelAttribute(): string
//     {
//         return $this->isCustomErrand()
//             ? ('طلب خاص' . ($this->errand_category ? " ({$this->errand_category})" : ''))
//             : 'طلب من المتاجر';
//     }

//     public function getErrandAttachmentUrlAttribute(): ?string
//     {
//         return $this->errand_attachment ? asset('storage/' . $this->errand_attachment) : null;
//     }

//     /**
//      * إرجاع إحداثيات أول محطة استلام (المتجر الأول أو موقع استلام المهمة الخاصة أو عنوان العميل)
//      *
//      * @return array{lat: float, lng: float}|null
//      */
//     public function getFirstPickupCoordinates(): ?array
//     {
//         if (! $this->isCustomErrand()) {
//             $firstStore = $this->subOrders()->with('store')->orderBy('pickup_sequence')->first()?->store;
//             if ($firstStore) {
//                 return ['lat' => (float) $firstStore->latitude, 'lng' => (float) $firstStore->longitude];
//             }
//         }

//         if ($this->pickup_latitude !== null && $this->pickup_longitude !== null) {
//             return ['lat' => (float) $this->pickup_latitude, 'lng' => (float) $this->pickup_longitude];
//         }

//         if ($this->address) {
//             return ['lat' => (float) $this->address->latitude, 'lng' => (float) $this->address->longitude];
//         }

//         return null;
//     }

//     public function invoices(): HasMany
//     {
//         return $this->hasMany(OrderInvoice::class);
//     }

//     public function customer(): BelongsTo
//     {
//         return $this->belongsTo(User::class, 'customer_id');
//     }

//     public function address(): BelongsTo
//     {
//         return $this->belongsTo(CustomerAddress::class, 'address_id');
//     }

//     public function captain(): BelongsTo
//     {
//         return $this->belongsTo(Captain::class, 'captain_id');
//     }

//     public function subOrders(): HasMany
//     {
//         return $this->hasMany(SubOrder::class, 'order_id')->orderBy('pickup_sequence');
//     }

//     public function assignments(): HasMany
//     {
//         return $this->hasMany(OrderAssignment::class, 'order_id');
//     }
// }