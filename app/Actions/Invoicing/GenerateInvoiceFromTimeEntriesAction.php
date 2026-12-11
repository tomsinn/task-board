<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateInvoiceFromTimeEntriesAction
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
     */
    public function execute(User $user, Team $team, Client $client, array $timeEntryIds, array $attributes): Invoice
    {
        // Validate the entries up front; every selected entry must be
        // unbilled, completed, and belong to the client's team.
        $entries = TimeEntry::query()
            ->unbilled()
            ->whereIn('id', $timeEntryIds)
            ->whereHas('project', fn ($query) => $query->whereHas('teams', fn ($teams) => $teams->whereKey($team->getKey())))
            ->with('task:id,title')
            ->get();

        $requestedIds = array_values(array_unique(array_map('intval', $timeEntryIds)));

        // Fail loudly instead of silently skipping entries that were already
        // billed, are not billable, or belong to another team.
        if ($entries->count() !== count($requestedIds)) {
            throw ValidationException::withMessages([
                'time_entry_ids' => 'One or more selected time entries are already billed, not billable, or not part of the selected team.',
            ]);
        }

        $project = isset($attributes['project_id'])
            ? Project::query()->findOrFail($attributes['project_id'])
            : null;

        $projectRate = $project?->hourly_rate_cents;
        $fallbackRate = $projectRate ?? $client->default_hourly_rate_cents;
        $rateOverride = $attributes['hourly_rate_cents'] ?? null;

        return DB::transaction(function () use ($user, $team, $client, $entries, $attributes, $project, $projectRate, $fallbackRate, $rateOverride): Invoice {
            $invoice = Invoice::query()->create([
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

            $position = 0;

            foreach ($entries as $entry) {
                $minutes = (int) round(((int) $entry->duration_seconds) / 60);

                if ($minutes <= 0) {
                    continue;
                }

                $rate = $rateOverride ?? ($entry->project_id === $project?->getKey() && $projectRate !== null
                    ? $projectRate
                    : $fallbackRate);

                // Amount in cents: (minutes / 60) * rate, rounded to whole cents.
                $amount = (int) round(($minutes / 60) * $rate);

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

            $this->recalculateInvoiceTotals->execute($invoice);

            return $invoice->load('items');
        });
    }
}
