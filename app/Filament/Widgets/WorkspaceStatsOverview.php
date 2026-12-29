<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Actions\Dashboard\BuildAdminDashboardMetricsAction;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WorkspaceStatsOverview extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 1;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $metrics = app(BuildAdminDashboardMetricsAction::class)->execute();

        return [
            $this->unbilledStat($metrics['unbilled_cents'], $metrics['unbilled_hours']),
            $this->receivablesStat(
                $metrics['sent_receivables_cents'],
                $metrics['overdue_receivables_cents'],
                $metrics['draft_invoices_count'],
            ),
            $this->weeklyHoursStat($metrics['weekly_hours'], $metrics['running_timers_count']),
            $this->activeSprintsStat($metrics['active_sprints_count'], $metrics['open_tasks_count']),
        ];
    }

    private function unbilledStat(int $unbilledCents, float $unbilledHours): Stat
    {
        return Stat::make('Unbilled Work', '$'.number_format($unbilledCents / 100, 2))
            ->description(number_format($unbilledHours, 1).' hrs ready to invoice')
            ->color($unbilledCents > 0 ? 'warning' : 'gray');
    }

    private function receivablesStat(int $sentCents, int $overdueCents, int $draftCount): Stat
    {
        return Stat::make('Open Receivables', '$'.number_format($sentCents / 100, 2))
            ->description('$'.number_format($overdueCents / 100, 2).' overdue · '.$draftCount.' draft invoices')
            ->color($overdueCents > 0 ? 'danger' : 'success');
    }

    private function weeklyHoursStat(float $weeklyHours, int $runningTimersCount): Stat
    {
        return Stat::make('Logged This Week', number_format($weeklyHours, 1).' hrs')
            ->description($runningTimersCount.' active timer(s) running now')
            ->color($runningTimersCount > 0 ? 'info' : 'gray');
    }

    private function activeSprintsStat(int $activeSprintsCount, int $openTasksCount): Stat
    {
        return Stat::make('Active Sprints', (string) $activeSprintsCount)
            ->description($openTasksCount.' open tasks across boards')
            ->color('primary');
    }
}
