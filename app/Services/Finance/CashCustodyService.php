<?php

namespace App\Services\Finance;

use App\Enums\LedgerEntryType;
use App\Models\Captain;
use App\Models\CashCustodyLedger;
use App\Models\CashSettlement;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CashCustodyService
{
    /**
     * تسجيل تحصيل الكاش من العميل عند إتمام التسليم وإضافته لعهدة الكابتن
     */
    public function recordCodCollection(Order $order, Captain $captain): CashCustodyLedger
    {
        return DB::transaction(function () use ($order, $captain): CashCustodyLedger {
            $lockedCaptain = Captain::whereKey($captain->id)->lockForUpdate()->firstOrFail();
            $collectedAmount = (float) $order->total_cash_to_collect;

            $newBalance = round((float) $lockedCaptain->current_cash_custody + $collectedAmount, 2);

            $lockedCaptain->update([
                'current_cash_custody' => $newBalance,
            ]);

            return CashCustodyLedger::create([
                'captain_id' => $lockedCaptain->id,
                'order_id' => $order->id,
                'settlement_id' => null,
                'entry_type' => LedgerEntryType::COD_COLLECTED,
                'signed_amount' => $collectedAmount,
                'balance_after' => $newBalance,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * تصفية واستلام الكاش من الكابتن لدى الإدارة المالية (FR-DASH-04 & BR-06)
     */
    public function settleCaptainCash(
        int $captainId,
        int $staffId,
        float $settledAmount,
        ?string $notes = null
    ): CashSettlement {
        if ($settledAmount <= 0) {
            throw new InvalidArgumentException('يجب أن يكون المبلغ المصفّى أكبر من الصفر.');
        }

        return DB::transaction(function () use ($captainId, $staffId, $settledAmount, $notes): CashSettlement {
            $lockedCaptain = Captain::whereKey($captainId)->lockForUpdate()->firstOrFail();
            $previousCustody = (float) $lockedCaptain->current_cash_custody;

            if ($settledAmount > $previousCustody) {
                throw new RuntimeException('المبلغ المدخل أكبر من رصيد العهدة النقدية الفعلي في يد الكابتن.');
            }

            $remainingCustody = round($previousCustody - $settledAmount, 2);

            $settlement = CashSettlement::create([
                'receipt_number' => 'STL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'captain_id' => $lockedCaptain->id,
                'received_by_staff_id' => $staffId,
                'previous_custody' => $previousCustody,
                'settled_amount' => $settledAmount,
                'remaining_custody' => $remainingCustody,
                'notes' => $notes,
                'settled_at' => now(),
            ]);

            $lockedCaptain->update([
                'current_cash_custody' => $remainingCustody,
            ]);

            CashCustodyLedger::create([
                'captain_id' => $lockedCaptain->id,
                'order_id' => null,
                'settlement_id' => $settlement->id,
                'entry_type' => LedgerEntryType::CASH_SETTLED,
                'signed_amount' => -1 * $settledAmount,
                'balance_after' => $remainingCustody,
                'created_at' => now(),
            ]);

            return $settlement->load(['captain.user', 'receivedByStaff']);
        });
    }
}