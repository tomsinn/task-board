<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\InvoiceStatus;
use App\Enums\SprintStatus;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

final class BuildAdminDashboardMetricsAction
{
    /**
     * Aggregate the executive workspace metrics shown on the admin dashboard.
     *
     * @return array{
     *     unbilled_cents: int,
     *     unbilled_hours: float,
     *     sent_receivables_cents: int,
     *     overdue_receivables_cents: int,
     *     draft_invoices_count: int,
     *     running_timers_count: int,
     *     weekly_hours: float,
     *     active_sprints_count: int,
     *     open_tasks_count: int,
     *     monthly_revenue: array{labels: list<string>, invoiced: list<float>, paid: list<float>},
     *     hours_by_project: array{labels: list<string>, hours: list<float>},
     * }
     */
    public function execute(): array
    {
        $unbilledEntries = $this->unbilledEntries();

        return [
            'unbilled_cents' => $this->unbilledCents($unbilledEntries),
            'unbilled_hours' => $this->unbilledHours($unbilledEntries),
            'sent_receivables_cents' => $this->sentReceivablesCents(),
            'overdue_receivables_cents' => $this->overdueReceivablesCents(),
            'draft_invoices_count' => Invoice::query()->where('status', InvoiceStatus::Draft)->count(),
            'running_timers_count' => TimeEntry::query()->running()->count(),
            'weekly_hours' => $this->weeklyHours(),
            'active_sprints_count' => Sprint::query()->where('status', SprintStatus::Active)->count(),
            'open_tasks_count' => $this->openTasksCount(),
            'monthly_revenue' => $this->monthlyRevenue(),
            'hours_by_project' => $this->hoursByProject(),
        ];
    }

    /**
     * @return Collection<int, TimeEntry>
     */
    private function unbilledEntries(): Collection
    {
        return TimeEntry::query()->unbilled()->with('project.client')->get();
    }

    /**
     * @param  Collection<int, TimeEntry>  $entries
     */
    private function unbilledCents(Collection $entries): int
    {
        $cents = 0;

        foreach ($entries as $entry) {
            $cents += $this->entryCents($entry);
        }

        return $cents;
    }

    private function entryCents(TimeEntry $entry): int
    {
        $clientRateCents = $entry->project->client?->default_hourly_rate_cents;
        $rateCents = $entry->project->hourly_rate_cents ?? $clientRateCents ?? 0;

        return (int) round($rateCents * $entry->duration_seconds / 3600);
    }

    /**
     * @param  Collection<int, TimeEntry>  $entries
     */
    private function unbilledHours(Collection $entries): float
    {
        return round($entries->sum('duration_seconds') / 3600, 1);
    }

    private function sentReceivablesCents(): int
    {
        return (int) Invoice::query()
            ->where('status', InvoiceStatus::Sent)
            ->sum('total_cents');
    }

    private function overdueReceivablesCents(): int
    {
        return (int) Invoice::query()
            ->where('status', InvoiceStatus::Sent)
            ->where('due_date', '<', Carbon::today())
            ->sum('total_cents');
    }

    /**
     * @return array{labels: list<string>, invoiced: list<float>, paid: list<float>}
     */
    private function monthlyRevenue(): array
    {
        $invoices = Invoice::query()
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Paid])
            ->where('issue_date', '>=', now()->startOfMonth()->subMonths(5)->toDateString())
            ->get(['issue_date', 'status', 'total_cents']);

        $buckets = $this->revenueMonthBuckets();

        foreach ($invoices as $invoice) {
            $this->addRevenueToBucket($buckets, $invoice);
        }

        return $this->shapeRevenue($buckets);
    }

    /**
     * @return array<string, array{label: string, invoiced: float, paid: float}>
     */
    private function revenueMonthBuckets(): array
    {
        $buckets = [];

        foreach (range(5, 0) as $offset) {
            $month = now()->startOfMonth()->subMonths($offset);

            $buckets[$month->format('Y-m')] = [
                'label' => $month->format('M'),
                'invoiced' => 0.0,
                'paid' => 0.0,
            ];
        }

        return $buckets;
    }

    /**
     * @param  array<string, array{label: string, invoiced: float, paid: float}>  $buckets
     */
    private function addRevenueToBucket(array &$buckets, Invoice $invoice): void
    {
        $key = $invoice->issue_date->format('Y-m');

        if (! array_key_exists($key, $buckets)) {
            return;
        }

        $dollars = $invoice->total_cents / 100;

        $buckets[$key]['invoiced'] += $dollars;

        if ($invoice->status === InvoiceStatus::Paid) {
            $buckets[$key]['paid'] += $dollars;
        }
    }

    /**
     * @param  array<string, array{label: string, invoiced: float, paid: float}>  $buckets
     * @return array{labels: list<string>, invoiced: list<float>, paid: list<float>}
     */
    private function shapeRevenue(array $buckets): array
    {
        return [
            'labels' => array_values(array_map(fn (array $bucket): string => $bucket['label'], $buckets)),
            'invoiced' => array_values(array_map(fn (array $bucket): float => round($bucket['invoiced'], 2), $buckets)),
            'paid' => array_values(array_map(fn (array $bucket): float => round($bucket['paid'], 2), $buckets)),
        ];
    }

    /**
     * @return array{labels: list<string>, hours: list<float>}
     */
    private function hoursByProject(): array
    {
        $entries = TimeEntry::query()
            ->where('started_at', '>=', now()->subDays(30))
            ->get(['project_id', 'duration_seconds']);

        $secondsByProject = $entries
            ->groupBy(fn (TimeEntry $entry): int => $entry->project_id)
            ->map(fn (Collection $group): int => (int) $group->sum('duration_seconds'))
            ->sortByDesc(static fn (int $seconds): int => $seconds)
            ->take(6);

        $projectNames = Project::query()
            ->whereIn('id', $secondsByProject->keys()->all())
            ->pluck('name', 'id');

        return [
            'labels' => array_values($secondsByProject->keys()
                ->map(fn (int $projectId): string => $projectNames->get($projectId, 'Unknown'))
                ->all()),
            'hours' => array_values($secondsByProject->values()
                ->map(fn (int $seconds): float => round($seconds / 3600, 1))
                ->all()),
        ];
    }

    private function weeklyHours(): float
    {
        $seconds = TimeEntry::query()
            ->where('started_at', '>=', now()->startOfWeek())
            ->sum('duration_seconds');

        return round((int) $seconds / 3600, 1);
    }

    private function openTasksCount(): int
    {
        return Task::query()
            ->whereHas('boardColumn', fn (Builder $query): Builder => $query->where('is_completed', false))
            ->count();
    }
}
