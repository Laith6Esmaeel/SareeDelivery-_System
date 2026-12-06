<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class OrdersCashChart extends ChartWidget
{
    protected ?string $heading = 'تحليل الطلبات والتحصيل النقدي (كاش - COD)';

    protected ?string $description = 'إجمالي مبالغ الكاش المطلوبة وعدد الطلبات خلال آخر 7 أيام';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'md' => 8,
    ];

    protected function getData(): array
    {
        $labels = [];
        $cashTotals = [];
        $ordersCounts = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->translatedFormat('D d/m');

            $dayQuery = Order::whereDate('created_at', $date);
            $cashTotals[] = round((float) (clone $dayQuery)->sum('total_cash_to_collect') / 1000, 1);
            $ordersCounts[] = (clone $dayQuery)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'إجمالي الكاش (بآلاف الليرة السورية)',
                    'data' => $cashTotals,
                    'borderColor' => '#E11D48',
                    'backgroundColor' => 'rgba(225, 29, 72, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'عدد الطلبات',
                    'data' => $ordersCounts,
                    'borderColor' => '#0EA5E9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.15)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}