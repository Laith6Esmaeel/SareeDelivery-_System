<?php

namespace App\Models;

use App\Models\Concerns\HasSpatialCoordinates;
use App\Models\Product;
use App\Models\StoreCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Store extends Model
{
    use HasSpatialCoordinates;

    protected $fillable = [
        'category_id',
        'name',
        'image',
        'address_text',
        'latitude',
        'longitude',
        'commission_rate',
        'is_open',
    ];

    protected $hidden = ['location'];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'commission_rate' => 'decimal:2',
            'is_open' => 'boolean',
        ];
    }
public function productCategories(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'store_id')->orderBy('sort_order');
    }
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'category_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'store_id');
    }
}