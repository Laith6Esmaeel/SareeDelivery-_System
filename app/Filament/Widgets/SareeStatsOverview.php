<?php

namespace App\Filament\Widgets;

use App\Enums\CaptainStatus;
use App\Enums\OrderStatus;
use App\Models\Captain;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SareeStatsOverview extends BaseWidget
{
    protected ?string $pollingInterval = '5s';

    protected function getStats(): array
    {
        $todayOrdersCount = Order::whereDate('created_at', today())->count();
        $deliveredTodayCount = Order::whereDate('created_at', today())
            ->where('status', OrderStatus::DELIVERED->value)
            ->count();

        $pendingDispatchCount = Order::where('status', OrderStatus::PENDING_DISPATCH->value)->count();
        $inProgressCount = Order::whereIn('status', [
            OrderStatus::ASSIGNED->value,
            OrderStatus::HEADING_TO_STORE->value,
            OrderStatus::ARRIVED_AT_STORE->value,
            OrderStatus::ON_THE_WAY->value,
        ])->count();

        $onlineCaptains = Captain::where('is_online', true)->count();
        $idleCaptains = Captain::where('is_online', true)
            ->where('status', CaptainStatus::IDLE->value)
            ->count();

        $totalCashInCustody = (float) Captain::sum('current_cash_custody');

        return [
            Stat::make('طلبات اليوم الإجمالية', (string) $todayOrdersCount)
                ->description("مكتمل: {$deliveredTodayCount} | جاري التوصيل: {$inProgressCount}")
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),

            Stat::make('طلبات بانتظار التوزيع', (string) $pendingDispatchCount)
                ->description($pendingDispatchCount > 0 ? 'تحتاج إسناداً فورياً لكابتن' : 'لا يوجد طابور انتظار')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingDispatchCount > 0 ? 'warning' : 'success'),

            Stat::make('الكباتن المتصلون (Online)', "{$onlineCaptains} كابتن")
                ->description("متاح حالياً للاستلام: {$idleCaptains} متور")
                ->descriptionIcon('heroicon-m-truck')
                ->color('success'),

            Stat::make('إجمالي الكاش في عهدة الأسطول', number_format($totalCashInCustody, 0) . ' ل.س')
                ->description('مبالغ محصلة نقداً بانتظار التصفية')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),
        ];
    }
}