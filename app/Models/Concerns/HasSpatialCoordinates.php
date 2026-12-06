<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @mixin Model
 */
trait HasSpatialCoordinates
{
    protected static function bootHasSpatialCoordinates(): void
    {
        static::saving(function (Model $model): void {
            /** @var self&Model $model */
            $latCol = $model->getLatitudeColumn();
            $lngCol = $model->getLongitudeColumn();
            $pointCol = $model->getSpatialPointColumn();

            $lat = $model->{$latCol} !== null ? (float) $model->{$latCol} : 33.5125;
            $lng = $model->{$lngCol} !== null ? (float) $model->{$lngCol} : 36.2780;

            $model->{$latCol} = $lat;
            $model->{$lngCol} = $lng;
            $model->{$pointCol} = DB::raw("ST_GeomFromText('POINT({$lng} {$lat})')");
        });
    }

    public function getLatitudeColumn(): string
    {
        return 'latitude';
    }

    public function getLongitudeColumn(): string
    {
        return 'longitude';
    }

    public function getSpatialPointColumn(): string
    {
        return 'location';
    }

    /**
     * نطاق استعلام لجلب السجلات ضمن نصف قطر محدد بالمتر باستخدام الفهرس المكاني مع حساب المسافة الفعلية
     */
    public function scopeWithinRadius(Builder $query, float $targetLat, float $targetLng, int $radiusMeters): Builder
    {
        $table = $this->getTable();
        $latCol = $this->getLatitudeColumn();
        $lngCol = $this->getLongitudeColumn();
        $pointCol = $this->getSpatialPointColumn();

        $radiusDegrees = ($radiusMeters / 111320) * 1.2;

        return $query
            ->selectRaw("
                {$table}.*,
                ROUND(
                    6371000 * ACOS(
                        LEAST(1.0, GREATEST(-1.0,
                            COS(RADIANS(?)) * COS(RADIANS({$table}.{$latCol})) *
                            COS(RADIANS({$table}.{$lngCol}) - RADIANS(?)) +
                            SIN(RADIANS(?)) * SIN(RADIANS({$table}.{$latCol}))
                        ))
                    )
                ) AS distance_meters
            ", [$targetLat, $targetLng, $targetLat])
            ->whereRaw(
                "MBRContains(ST_Buffer(ST_GeomFromText('POINT({$targetLng} {$targetLat})'), ?), {$table}.{$pointCol})",
                [$radiusDegrees]
            )
            ->having('distance_meters', '<=', $radiusMeters)
            ->orderBy('distance_meters', 'asc');
    }
}