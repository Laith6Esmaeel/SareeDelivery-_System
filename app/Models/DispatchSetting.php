<?php

namespace App\Models;

use App\Enums\DispatchMode;
use Illuminate\Database\Eloquent\Model;

class DispatchSetting extends Model
{
    protected $fillable = [
        'dispatch_mode',
        'max_search_radius_meters',
        'offer_timeout_seconds',
        'updated_by_staff_id',
    ];

    protected function casts(): array
    {
        return [
            'dispatch_mode' => DispatchMode::class,
            'max_search_radius_meters' => 'integer',
            'offer_timeout_seconds' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate(['id' => 1], [
            'dispatch_mode' => DispatchMode::AUTO_SMART,
            'max_search_radius_meters' => 5000,
            'offer_timeout_seconds' => 45,
        ]);
    }
}