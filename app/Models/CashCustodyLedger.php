<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CashCustodyLedger extends Model
{
    public $timestamps = false;

    protected $table = 'cash_custody_ledger';

    protected $fillable = [
        'captain_id',
        'order_id',
        'settlement_id',
        'entry_type',
        'signed_amount',
        'balance_after',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => LedgerEntryType::class,
            'signed_amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    /**
     * تطبيق قاعدة العمل BR-06: دفتر الأستاذ المالي سجل تدقيق غير قابل للتعديل أو الحذف
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('لا يمكن تعديل قيود دفتر الأستاذ المالي للعهدة النقدية (BR-06).');
        });

        static::deleting(function () {
            throw new LogicException('لا يمكن حذف قيود دفتر الأستاذ المالي للعهدة النقدية (BR-06).');
        });
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class, 'captain_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CashSettlement::class, 'settlement_id');
    }
}