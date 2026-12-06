<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case COD_COLLECTED = 'COD_COLLECTED';
    case CASH_SETTLED = 'CASH_SETTLED';

    public function label(): string
    {
        return match ($this) {
            self::COD_COLLECTED => 'تحصيل كاش من عميل (+)',
            self::CASH_SETTLED => 'تصفية وتوريد للإدارة (-)',
        };
    }
}