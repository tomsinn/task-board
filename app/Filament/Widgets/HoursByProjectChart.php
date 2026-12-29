<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Actions\Dashboard\BuildAdminDashboardMetricsAction;
use Filament\Widgets\ChartWidget;

class HoursByProjectChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected ?string $heading = 'Hours by Project (Last 30 Days)';

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $hours = app(BuildAdminDashboardMetricsAction::class)->execute()['hours_by_project'];

        return [
            'datasets' => [
                ['label' => 'Hours', 'data' => $hours['hours']],
            ],
            'labels' => $hours['labels'],
        ];
    }
}
