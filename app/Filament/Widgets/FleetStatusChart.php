<?php

namespace App\Filament\Widgets;

use App\Enums\CaptainStatus;
use App\Models\Captain;
use Filament\Widgets\ChartWidget;

class FleetStatusChart extends ChartWidget
{
    protected ?string $heading = 'جاهزية أسطول المتورات';

    protected ?string $description = 'توزيع الكباتن حسب حالة الاتصال والانشغال';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = [
        'md' => 4,
    ];

    protected function getData(): array
    {
        $idleCount = Captain::where('is_online', true)
            ->where('status', CaptainStatus::IDLE->value)
            ->count();

        $busyCount = Captain::where('is_online', true)
            ->where('status', CaptainStatus::BUSY->value)
            ->count();

        $offlineCount = Captain::where('is_online', false)->count();

        return [
            'datasets' => [
                [
                    'label' => 'عدد الكباتن',
                    'data' => [$idleCount, $busyCount, $offlineCount],
                    'backgroundColor' => [
                        '#10B981', // أخضر: متاح
                        '#E11D48', // أحمر سريع: في توصيل
                        '#94A3B8', // رمادي: غير متصل
                    ],
                    'borderWidth' => 2,
                    'borderColor' => '#FFFFFF',
                ],
            ],
            'labels' => [
                'متاح للاستلام (Online)',
                'في مهمة توصيل (Busy)',
                'غير متصل (Offline)',
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}