<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case OFFERED = 'OFFERED';
    case ACCEPTED = 'ACCEPTED';
    case REJECTED = 'REJECTED';
    case EXPIRED = 'EXPIRED';
    case REVOKED = 'REVOKED';

    public function label(): string
    {
        return match ($this) {
            self::OFFERED => 'بانتظار رد الكابتن',
            self::ACCEPTED => 'مقبول',
            self::REJECTED => 'مرفوض من الكابتن',
            self::EXPIRED => 'انتهت المهلة (45 ثانية)',
            self::REVOKED => 'مسحوب من المشرف',
        };
    }
}