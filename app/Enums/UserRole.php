<?php

namespace App\Enums;

enum UserRole: string
{
    case CUSTOMER = 'CUSTOMER';
    case CAPTAIN = 'CAPTAIN';
    case DISPATCHER = 'DISPATCHER';
    case FINANCE_ADMIN = 'FINANCE_ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::CUSTOMER => 'عميل',
            self::CAPTAIN => 'كابتن توصيل',
            self::DISPATCHER => 'مشرف عمليات',
            self::FINANCE_ADMIN => 'مدير مالي وإدارة',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::CUSTOMER => 'info',
            self::CAPTAIN => 'danger',
            self::DISPATCHER => 'warning',
            self::FINANCE_ADMIN => 'success',
        };
    }
}