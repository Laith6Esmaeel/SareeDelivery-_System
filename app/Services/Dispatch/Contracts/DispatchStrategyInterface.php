<?php

namespace App\Services\Dispatch\Contracts;

use App\Enums\DispatchMode;
use App\Models\Captain;
use App\Models\Order;

interface DispatchStrategyInterface
{
    public function mode(): DispatchMode;

    /**
     * اختيار الكابتن الأنسب للطلب وفق الاستراتيجية المفعلة وقواعد العمل
     */
    public function selectCaptain(Order $order, ?int $targetCaptainId = null): ?Captain;
}