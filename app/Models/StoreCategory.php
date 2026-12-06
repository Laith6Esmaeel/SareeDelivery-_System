<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreCategory extends Model
{
    protected $fillable = [
        'name_ar',
        'icon_slug',
        'sort_order',
    ];

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class, 'category_id');
    }
}