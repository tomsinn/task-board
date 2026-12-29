<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Actions\Dashboard\BuildAdminDashboardMetricsAction;
use Filament\Widgets\ChartWidget;

class HoursByProjectChart extends ChartWidget
{
    /**
     * Palette cycled across project segments so adjacent slices stay distinct.
     *
     * @var list<string>
     */
    private const CHART_COLORS = ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4'];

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
                ['label' => 'Hours', 'data' => $hours['hours'], 'backgroundColor' => $this->segmentColors(count($hours['hours']))],
            ],
            'labels' => $hours['labels'],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function segmentColors(int $count): array
    {
        $colors = [];

        for ($index = 0; $index < $count; $index++) {
            $colors[] = self::CHART_COLORS[$index % count(self::CHART_COLORS)];
        }

        return $colors;
    }
}
