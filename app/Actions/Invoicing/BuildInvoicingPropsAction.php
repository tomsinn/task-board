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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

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
     *     filters: array{team_id: int|null, status: string|null},
     * }
     */
    public function execute(Request $request, User $user, ?int $teamId = null, ?string $status = null): array
    {
        $clients = Client::query()
            ->visibleTo($user)
            ->when($teamId !== null, fn (Builder $query): Builder => $query->where('team_id', $teamId))
            ->orderBy('name')
            ->get();

        $projects = Project::query()
            ->visibleTo($user)
            ->when($teamId !== null, fn (Builder $query): Builder => $query->whereHas('teams', fn (Builder $teamQuery): Builder => $teamQuery->whereKey($teamId)))
            ->orderBy('name')
            ->get(['id', 'name', 'key', 'client_id', 'hourly_rate_cents']);

        $unbilledEntries = TimeEntry::query()
            ->unbilled()
            ->with(['project.client:id,name', 'task:id,title', 'user:id,name'])
            ->whereHas('project', fn (Builder $query): Builder => $query->visibleTo($user))
            ->when($teamId !== null, fn (Builder $query): Builder => $query->whereHas('project.teams', fn (Builder $teamQuery): Builder => $teamQuery->whereKey($teamId)))
            ->orderByDesc('started_at')
            ->get();

        $invoices = Invoice::query()
            ->with(['client:id,name', 'project:id,name,key', 'items', 'createdBy:id,name'])
            ->visibleTo($user)
            ->when($teamId !== null, fn (Builder $query): Builder => $query->where('team_id', $teamId))
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->orderByDesc('id')
            ->get();

        return [
            'clients' => ClientResource::collection($clients)->resolve($request),
            'projects' => $projects
                ->map(fn (Project $project): array => [
                    'id' => (int) $project->getKey(),
                    'name' => $project->name,
                    'key' => $project->key,
                    'client_id' => $project->client_id !== null ? (int) $project->client_id : null,
                    'hourly_rate_cents' => $project->hourly_rate_cents !== null ? (int) $project->hourly_rate_cents : null,
                ])
                ->values()
                ->all(),
            'unbilled_entries' => $unbilledEntries
                ->map(fn (TimeEntry $entry): array => $this->mapUnbilledEntry($entry))
                ->values()
                ->all(),
            'unbilled_totals' => [
                'minutes' => (int) $unbilledEntries->sum(fn (TimeEntry $entry): int => (int) round(((int) $entry->duration_seconds) / 60)),
                'estimated_amount_cents' => (int) $unbilledEntries
                    ->sum(fn (TimeEntry $entry): int => $this->estimateAmountCents($entry)),
            ],
            'invoices' => InvoiceResource::collection($invoices)->resolve($request),
            'filters' => [
                'team_id' => $teamId,
                'status' => $status,
            ],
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
            'quantity_minutes' => (int) round(((int) $entry->duration_seconds) / 60),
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
     * Estimate the amount in cents for an unbilled entry using the project
     * hourly rate, falling back to the project client's default rate.
     */
    private function estimateAmountCents(TimeEntry $entry): int
    {
        $minutes = ((int) $entry->duration_seconds) / 60;

        $clientRate = $entry->project->client?->default_hourly_rate_cents;
        $rate = $entry->project->hourly_rate_cents ?? $clientRate;

        if ($rate === null) {
            return 0;
        }

        return (int) round($minutes * $rate);
    }
}
