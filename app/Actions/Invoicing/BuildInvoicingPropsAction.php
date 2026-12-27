<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Http\Resources\ClientResource;
use App\Http\Resources\InvoiceResource;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class BuildInvoicingPropsAction
{
    /**
     * Build the Inertia page props for the invoicing overview.
     *
     * @return array{
     *     clients: array<int, array<string, mixed>>,
     *     projects: array<int, array{id: int, name: string, key: string, client_id: int|null, hourly_rate_cents: int|null}>,
     *     unbilled_entries: array<int, array<string, mixed>>,
     *     unbilled_totals: array{minutes: int, estimated_amount_cents: int},
     *     invoices: array<int, array<string, mixed>>,
     *     week_start: string|null,
     *     week_end: string|null,
     *     filters: array{team_id: int|null, status: string|null},
     * }
     */
    public function execute(User $user, ?int $teamId = null, ?string $status = null, ?string $week = null): array
    {
        $weekStart = $week !== null ? CarbonImmutable::parse($week)->startOfWeek() : null;
        $weekEnd = $weekStart?->endOfWeek();

        $clients = $this->visibleClients($user, $teamId);
        $projects = $this->visibleProjects($user, $teamId);
        $unbilledEntries = $this->unbilledEntries($user, $teamId);
        $invoices = $this->visibleInvoices($user, $teamId, $status, $weekStart, $weekEnd);

        return [
            'clients' => ClientResource::collection($clients)->resolve(),
            'projects' => $this->serializeProjectOptions($projects),
            'unbilled_entries' => $unbilledEntries
                ->map(fn (TimeEntry $entry): array => $this->mapUnbilledEntry($entry))
                ->values()
                ->all(),
            'unbilled_totals' => $this->buildUnbilledTotals($unbilledEntries),
            'invoices' => InvoiceResource::collection($invoices)->resolve(),
            'week_start' => $weekStart?->toDateString(),
            'week_end' => $weekEnd?->toDateString(),
            'filters' => [
                'team_id' => $teamId,
                'status' => $status,
            ],
        ];
    }

    /**
     * Fetch the clients visible to the user, optionally narrowed to a team.
     *
     * @return Collection<int, Client>
     */
    private function visibleClients(User $user, ?int $teamId): Collection
    {
        return Client::query()
            ->visibleTo($user)
            ->when($teamId !== null, fn (Builder $query): Builder => $query->where('team_id', $teamId))
            ->orderBy('name')
            ->get();
    }

    /**
     * Fetch the projects visible to the user as invoicing options,
     * optionally narrowed to a team.
     *
     * @return Collection<int, Project>
     */
    private function visibleProjects(User $user, ?int $teamId): Collection
    {
        return Project::query()
            ->visibleTo($user)
            ->when($teamId !== null, fn (Builder $query): Builder => $query->whereHas('teams', fn (Builder $teamQuery): Builder => $teamQuery->whereKey($teamId)))
            ->orderBy('name')
            ->get(['id', 'name', 'key', 'client_id', 'hourly_rate_cents']);
    }

    /**
     * Fetch the completed unbilled time entries offered for invoicing,
     * optionally narrowed to a team.
     *
     * @return Collection<int, TimeEntry>
     */
    private function unbilledEntries(User $user, ?int $teamId): Collection
    {
        return TimeEntry::query()
            ->unbilled()
            ->with(['project.client:id,name', 'task:id,title', 'user:id,name'])
            ->whereHas('project', fn (Builder $query): Builder => $query->visibleTo($user))
            ->when($teamId !== null, fn (Builder $query): Builder => $query->whereHas('project.teams', fn (Builder $teamQuery): Builder => $teamQuery->whereKey($teamId)))
            ->orderByDesc('started_at')
            ->get();
    }

    /**
     * Fetch the invoices visible to the user, optionally filtered by
     * team, status, and issue date week.
     *
     * @return Collection<int, Invoice>
     */
    private function visibleInvoices(User $user, ?int $teamId, ?string $status, ?CarbonImmutable $weekStart, ?CarbonImmutable $weekEnd): Collection
    {
        return Invoice::query()
            ->with(['client:id,name', 'project:id,name,key', 'items', 'createdBy:id,name'])
            ->visibleTo($user)
            ->when($teamId !== null, fn (Builder $query): Builder => $query->where('team_id', $teamId))
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->when($weekStart !== null && $weekEnd !== null, fn (Builder $query): Builder => $query
                ->whereBetween('issue_date', [$weekStart->toDateString(), $weekEnd->toDateString()]))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Serialize the projects as invoicing option rows.
     *
     * @param  Collection<int, Project>  $projects
     * @return array<int, array{id: int, name: string, key: string, client_id: int|null, hourly_rate_cents: int|null}>
     */
    private function serializeProjectOptions(Collection $projects): array
    {
        return $projects
            ->map(fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
                'client_id' => $project->client_id !== null ? (int) $project->client_id : null,
                'hourly_rate_cents' => $project->hourly_rate_cents !== null ? (int) $project->hourly_rate_cents : null,
            ])
            ->values()
            ->all();
    }

    /**
     * Sum the whole minutes and estimated amounts across the unbilled entries.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array{minutes: int, estimated_amount_cents: int}
     */
    private function buildUnbilledTotals(Collection $entries): array
    {
        return [
            'minutes' => (int) $entries->sum(fn (TimeEntry $entry): int => $this->minutesFor($entry)),
            'estimated_amount_cents' => (int) $entries->sum(fn (TimeEntry $entry): int => $this->estimateAmountCents($entry)),
        ];
    }

    /**
     * Map a single unbilled time entry to its Inertia payload shape.
     *
     * @return array<string, mixed>
     */
    private function mapUnbilledEntry(TimeEntry $entry): array
    {
        $taskTitle = $entry->task?->title;

        return [
            'id' => (int) $entry->getKey(),
            'description' => $entry->description ?? $taskTitle ?? 'Billable time',
            'started_at' => $entry->started_at->toIso8601String(),
            'ended_at' => $entry->ended_at?->toIso8601String(),
            'duration_seconds' => (int) $entry->duration_seconds,
            'quantity_minutes' => $this->minutesFor($entry),
            'estimated_amount_cents' => $this->estimateAmountCents($entry),
            'project' => [
                'id' => (int) $entry->project->getKey(),
                'name' => $entry->project->name,
                'key' => $entry->project->key,
            ],
            'task' => $entry->task !== null ? [
                'id' => (int) $entry->task->getKey(),
                'title' => $entry->task->title,
            ] : null,
            'user' => [
                'id' => (int) $entry->user->getKey(),
                'name' => $entry->user->name,
            ],
        ];
    }

    /**
     * Convert an entry's duration in seconds to whole minutes.
     */
    private function minutesFor(TimeEntry $entry): int
    {
        return (int) round(((int) $entry->duration_seconds) / 60);
    }

    /**
     * Estimate the amount in cents for an unbilled entry using the project
     * hourly rate, falling back to the project client's default rate.
     */
    private function estimateAmountCents(TimeEntry $entry): int
    {
        $minutes = $this->minutesFor($entry);

        if ($minutes <= 0) {
            return 0;
        }

        $clientRate = $entry->project->client?->default_hourly_rate_cents;
        $rate = $entry->project->hourly_rate_cents ?? $clientRate;

        if ($rate === null) {
            return 0;
        }

        return (int) round(($minutes / 60) * $rate);
    }
}
