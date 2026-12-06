<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'description',
        'image',
        'attachments',
        'action_url',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $appends = ['image_url', 'attachment_urls'];

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    /**
     * @return array<int, string>
     */
    public function getAttachmentUrlsAttribute(): array
    {
        return collect($this->attachments ?? [])
            ->filter()
            ->map(fn (string $path) => asset('storage/' . $path))
            ->values()
            ->all();
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }
}