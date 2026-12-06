<?php

namespace App\Models;

use App\Enums\CaptainStatus;
use App\Models\Concerns\HasSpatialCoordinates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Captain extends Model
{
    use HasSpatialCoordinates;

    protected $fillable = [
        'user_id',
        'vehicle_plate',
        'vehicle_model',
        'is_online',
        'status',
        'current_cash_custody',
        'max_cash_limit',
        'current_lat',
        'current_lng',
        'last_location_at',
    ];

    protected $hidden = ['current_location'];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'status' => CaptainStatus::class,
            'current_cash_custody' => 'decimal:2',
            'max_cash_limit' => 'decimal:2',
            'current_lat' => 'float',
            'current_lng' => 'float',
            'last_location_at' => 'datetime',
        ];
    }

    public function getLatitudeColumn(): string
    {
        return 'current_lat';
    }

    public function getLongitudeColumn(): string
    {
        return 'current_lng';
    }

    public function getSpatialPointColumn(): string
    {
        return 'current_location';
    }

    /**
     * قاعدة العمل BR-02: التحقق من أهلية الكابتن لاستقبال طلب جديد بناءً على سقف العهدة النقدية
     */
    public function canAcceptOrder(float $orderTotalCash): bool
    {
        if (! $this->is_online || $this->status !== CaptainStatus::IDLE) {
            return false;
        }

        return ((float) $this->current_cash_custody + $orderTotalCash) <= (float) $this->max_cash_limit;
    }

    /**
     * نسبة امتلاء العهدة النقدية لعرضها في شريط التقدم (FR-CAPT-04 & FR-CAPT-05)
     */
    public function custodyUsagePercentage(): float
    {
        if ((float) $this->max_cash_limit <= 0) {
            return 100.0;
        }

        return round(((float) $this->current_cash_custody / (float) $this->max_cash_limit) * 100, 1);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'captain_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(OrderAssignment::class, 'captain_id');
    }

    public function custodyLedger(): HasMany
    {
        return $this->hasMany(CashCustodyLedger::class, 'captain_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(CashSettlement::class, 'captain_id');
    }
}