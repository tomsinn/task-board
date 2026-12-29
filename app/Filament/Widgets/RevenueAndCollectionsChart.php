<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Actions\Dashboard\BuildAdminDashboardMetricsAction;
use Filament\Widgets\ChartWidget;

class RevenueAndCollectionsChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    protected ?string $heading = 'Revenue & Collections (Last 6 Months)';

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $revenue = app(BuildAdminDashboardMetricsAction::class)->execute()['monthly_revenue'];

        return [
            'datasets' => [
                ['label' => 'Invoiced', 'data' => $revenue['invoiced'], 'backgroundColor' => '#6366f1'],
                ['label' => 'Paid', 'data' => $revenue['paid'], 'backgroundColor' => '#10b981'],
            ],
            'labels' => $revenue['labels'],
        ];
    }
}
