<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class GenerateInvoiceFromTimeEntriesAction
{
    public function __construct(
        private readonly GenerateNextInvoiceNumberAction $invoiceNumberAction,
        private readonly RecalculateInvoiceTotalsAction $recalculateInvoiceTotals,
    ) {}

    /**
     * Create a draft invoice from the given unbilled, completed time entries.
     *
     * @param  User  $user  The authenticated user generating the invoice.
     * @param  Team  $team  The team the invoice belongs to.
     * @param  Client  $client  The client to bill.
     * @param  list<int>  $timeEntryIds  IDs of unbilled time entries to include.
     * @param  array{project_id?: int|null, issue_date?: string, due_date?: string, tax_rate_bps?: int|null, hourly_rate_cents?: int|null, notes?: string|null}  $attributes
     *
     * @throws Throwable
     */
    public function execute(User $user, Team $team, Client $client, array $timeEntryIds, array $attributes): Invoice
    {
        $entries = $this->resolveValidTimeEntries($timeEntryIds, $team);
        $project = $this->resolveProject($attributes);

        $projectRate = $project?->hourly_rate_cents;
        $fallbackRate = $projectRate ?? $client->default_hourly_rate_cents;
        $rateOverride = $attributes['hourly_rate_cents'] ?? null;

        return DB::transaction(function () use ($user, $team, $client, $entries, $attributes, $project, $projectRate, $fallbackRate, $rateOverride): Invoice {
            $invoice = $this->createInvoice($user, $team, $client, $project, $attributes);

            $this->createInvoiceItems($invoice, $entries, $project, $projectRate, $fallbackRate, $rateOverride);

            $this->recalculateInvoiceTotals->execute($invoice);

            return $invoice->load('items');
        });
    }

    /**
     * Fetch and validate that all requested time entries are unbilled, completed,
     * and belong to the given team.
     *
     * @param  list<int>  $timeEntryIds
     * @return Collection<int, TimeEntry>
     *
     * @throws ValidationException
     */
    private function resolveValidTimeEntries(array $timeEntryIds, Team $team): Collection
    {
        $entries = TimeEntry::query()
            ->unbilled()
            ->whereIn('id', $timeEntryIds)
            ->whereHas('project', fn ($query) => $query->whereHas('teams', fn ($teams) => $teams->whereKey($team->getKey())))
            ->with('task:id,title')
            ->get();

        $requestedIds = array_values(array_unique(array_map('intval', $timeEntryIds)));

        if ($entries->count() !== count($requestedIds)) {
            throw ValidationException::withMessages([
                'time_entry_ids' => 'One or more selected time entries are already billed, not billable, or not part of the selected team.',
            ]);
        }

        return $entries;
    }

    /**
     * Resolve the optional project from the given attributes.
     *
     * @param  array{project_id?: int|null}  $attributes
     *
     * @throws ModelNotFoundException
     */
    private function resolveProject(array $attributes): ?Project
    {
        return isset($attributes['project_id'])
            ? Project::query()->findOrFail($attributes['project_id'])
            : null;
    }

    /**
     * Create the invoice record with all attributes.
     *
     * @param  array{issue_date?: string, due_date?: string, tax_rate_bps?: int|null, notes?: string|null}  $attributes
     */
    private function createInvoice(User $user, Team $team, Client $client, ?Project $project, array $attributes): Invoice
    {
        return Invoice::query()->create([
            'team_id' => $team->getKey(),
            'client_id' => $client->getKey(),
            'project_id' => $project?->getKey(),
            'created_by_id' => $user->getKey(),
            'invoice_number' => $this->invoiceNumberAction->execute((int) $team->getKey()),
            'issue_date' => $attributes['issue_date'] ?? now()->toDateString(),
            'due_date' => $attributes['due_date'] ?? now()->addDays(14)->toDateString(),
            'tax_rate_bps' => $attributes['tax_rate_bps'] ?? 0,
            'notes' => $attributes['notes'] ?? null,
        ]);
    }

    /**
     * Create line items for each billable time entry and link them to the invoice.
     *
     * @param  Collection<int, TimeEntry>  $entries
     */
    private function createInvoiceItems(
        Invoice $invoice,
        Collection $entries,
        ?Project $project,
        ?int $projectRate,
        int $fallbackRate,
        ?int $rateOverride,
    ): void {
        $position = 0;

        foreach ($entries as $entry) {
            $minutes = (int) round(((int) $entry->duration_seconds) / 60);

            if ($minutes <= 0) {
                continue;
            }

            $rate = $this->resolveRateForEntry($entry, $project, $projectRate, $fallbackRate, $rateOverride);
            $amount = $this->calculateAmountInCents($minutes, $rate);

            $taskTitle = $entry->task?->title;

            $invoice->items()->create([
                'time_entry_id' => $entry->getKey(),
                'description' => $entry->description ?? $taskTitle ?? 'Billable time',
                'quantity_minutes' => $minutes,
                'unit_rate_cents' => $rate,
                'amount_cents' => $amount,
                'position' => $position,
            ]);

            $entry->forceFill(['invoice_id' => $invoice->getKey()])->save();

            $position++;
        }
    }

    /**
     * Resolve the hourly rate for a single time entry.
     *
     * Priority: explicit override → project rate (when the entry belongs to the invoiced project
     * and the project has a rate set) → client default fallback rate.
     */
    private function resolveRateForEntry(
        TimeEntry $entry,
        ?Project $project,
        ?int $projectRate,
        int $fallbackRate,
        ?int $rateOverride,
    ): int {
        if ($rateOverride !== null) {
            return $rateOverride;
        }

        if ($projectRate !== null && $entry->project_id === $project?->getKey()) {
            return $projectRate;
        }

        return $fallbackRate;
    }

    /**
     * Calculate the billed amount in cents from minutes and hourly rate.
     *
     * Formula: (minutes / 60) * rate, rounded to whole cents.
     */
    private function calculateAmountInCents(int $minutes, int $rate): int
    {
        return (int) round(($minutes / 60) * $rate);
    }
}
