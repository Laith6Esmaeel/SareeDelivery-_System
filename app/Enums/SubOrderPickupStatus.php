<?php

namespace App\Enums;

enum SubOrderPickupStatus: string
{
    case PENDING = 'PENDING';
    case ARRIVED = 'ARRIVED';
    case PICKED_UP = 'PICKED_UP';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'بانتظار الاستلام',
            self::ARRIVED => 'وصل الكابتن للمتجر',
            self::PICKED_UP => 'تم الاستلام من المتجر',
        };
    }
}