<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Enums\DispatchMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAssignment extends Model
{
    protected $fillable = [
        'order_id',
        'captain_id',
        'dispatch_type',
        'status',
        'assigned_at',
        'expires_at',
        'responded_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'dispatch_type' => DispatchMode::class,
            'status' => AssignmentStatus::class,
            'assigned_at' => 'datetime',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->expires_at);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class, 'captain_id');
    }
}