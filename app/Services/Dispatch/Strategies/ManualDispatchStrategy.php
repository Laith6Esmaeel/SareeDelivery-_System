<?php

namespace App\Services\Dispatch\Strategies;

use App\Enums\DispatchMode;
use App\Models\Captain;
use App\Models\Order;
use App\Services\Dispatch\Contracts\DispatchStrategyInterface;
use InvalidArgumentException;
use RuntimeException;

class ManualDispatchStrategy implements DispatchStrategyInterface
{
    public function mode(): DispatchMode
    {
        return DispatchMode::MANUAL;
    }

    public function selectCaptain(Order $order, ?int $targetCaptainId = null): ?Captain
    {
        if (! $targetCaptainId) {
            throw new InvalidArgumentException('يجب تحديد معرف الكابتن عند استخدام التوزيع اليدوي.');
        }

        $captain = Captain::with('user')->findOrFail($targetCaptainId);

        if (! $captain->canAcceptOrder((float) $order->total_cash_to_collect)) {
            throw new RuntimeException('الكابتن المحدد غير متاح حالياً أو أن قيمة الطلب ستتجاوز سقف العهدة النقدية المسموح له (BR-02).');
        }

        return $captain;
    }
}