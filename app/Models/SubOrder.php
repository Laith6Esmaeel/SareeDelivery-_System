<?php

namespace App\Models;

use App\Enums\SubOrderPickupStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubOrder extends Model
{
    protected $fillable = [
        'order_id',
        'store_id',
        'pickup_sequence',
        'pickup_status',
        'store_subtotal',
        'arrived_at_store_at',
        'picked_up_at',
    ];

    protected function casts(): array
    {
        return [
            'pickup_status' => SubOrderPickupStatus::class,
            'store_subtotal' => 'decimal:2',
            'arrived_at_store_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'sub_order_id');
    }
}