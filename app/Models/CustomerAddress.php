<?php

namespace App\Models;

use App\Models\Concerns\HasSpatialCoordinates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    use HasSpatialCoordinates;

    protected $fillable = [
        'user_id',
        'label',
        'street_details',
        'latitude',
        'longitude',
        'is_default',
    ];

    protected $hidden = ['location'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_default' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}