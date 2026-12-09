<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'title',
        'discount_target',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_order_amount',
        'first_order_only',
        'store_id',
        'usage_limit',
        'per_user_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount_amount' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'first_order_only' => 'boolean',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PromoCode $promo): void {
            $promo->code = strtoupper(trim($promo->code));
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(PromoCodeUsage::class, 'promo_code_id');
    }

    public function calculateDiscountAmount(float $baseAmount): float
    {
        if ($baseAmount <= 0) {
            return 0.0;
        }

        if ($this->discount_type === 'percentage') {$raw = $baseAmount * ((float)$this->discount_value / 100.0);
            if ($this->max_discount_amount !== null && (float) $this->max_discount_amount > 0) {$raw = min($raw, (float)$this->max_discount_amount);
            }

            return round(min($baseAmount,$raw), 2);
        }

        return round(min($baseAmount, (float)$this->discount_value), 2);
    }
}