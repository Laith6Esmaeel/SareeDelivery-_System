<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING_DISPATCH = 'PENDING_DISPATCH';
    case ASSIGNED = 'ASSIGNED';
    case HEADING_TO_STORE = 'HEADING_TO_STORE';
    case ARRIVED_AT_STORE = 'ARRIVED_AT_STORE';
    case ON_THE_WAY = 'ON_THE_WAY';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_DISPATCH => 'بانتظار التوزيع',
            self::ASSIGNED => 'تم الإسناد لكابتن',
            self::HEADING_TO_STORE => 'الكابتن متجه للمتاجر',
            self::ARRIVED_AT_STORE => 'الكابتن في المتجر',
            self::ON_THE_WAY => 'في الطريق إليك',
            self::DELIVERED => 'تم التسليم وتحصيل الكاش',
            self::CANCELLED => 'ملغي',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING_DISPATCH => 'warning',
            self::ASSIGNED => 'info',
            self::HEADING_TO_STORE, self::ARRIVED_AT_STORE => 'primary',
            self::ON_THE_WAY => 'danger',
            self::DELIVERED => 'success',
            self::CANCELLED => 'gray',
        };
    }

    /**
     * التحقق من القاعدة BR-07: هل يسمح للعميل بإلغاء الطلب في هذه الحالة؟
     */
    public function isCancellableByCustomer(): bool
    {
        return in_array($this, [
            self::PENDING_DISPATCH,
            self::ASSIGNED,
        ], true);
    }
}