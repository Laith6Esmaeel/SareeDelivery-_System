<?php

namespace App\Enums;

enum CaptainStatus: string
{
    case IDLE = 'IDLE';
    case BUSY = 'BUSY';
    case SUSPENDED = 'SUSPENDED';

    public function label(): string
    {
        return match ($this) {
            self::IDLE => 'متاح للطلبات',
            self::BUSY => 'في مهمة توصيل',
            self::SUSPENDED => 'موقوف مؤقتاً',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::IDLE => 'success',
            self::BUSY => 'danger',
            self::SUSPENDED => 'gray',
        };
    }
}