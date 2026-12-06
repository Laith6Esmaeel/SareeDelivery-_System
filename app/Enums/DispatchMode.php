<?php

namespace App\Enums;

enum DispatchMode: string
{
    case AUTO_SMART = 'AUTO_SMART';
    case MANUAL = 'MANUAL';

    public function label(): string
    {
        return match ($this) {
            self::AUTO_SMART => 'توزيع تلقائي ذكي',
            self::MANUAL => 'توزيع يدوي عبر المشرف',
        };
    }
}