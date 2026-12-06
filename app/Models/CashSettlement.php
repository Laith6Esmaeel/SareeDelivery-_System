<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashSettlement extends Model
{
    protected $fillable = [
        'receipt_number',
        'captain_id',
        'received_by_staff_id',
        'previous_custody',
        'settled_amount',
        'remaining_custody',
        'notes',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_custody' => 'decimal:2',
            'settled_amount' => 'decimal:2',
            'remaining_custody' => 'decimal:2',
            'settled_at' => 'datetime',
        ];
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class, 'captain_id');
    }

    public function receivedByStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_staff_id');
    }
}