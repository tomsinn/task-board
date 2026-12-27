<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ($this->invoiceData() as $spec) {
            $this->seedInvoice($spec);
        }
    }

    /**
     * Create one invoice together with its dedicated billable time entries
     * and line items. Entries created here are billed immediately, so the
     * unbilled demo entries from ClientSeeder stay untouched.
     *
     * @param  array{
     *     number: string,
     *     status: InvoiceStatus,
     *     team_name: string,
     *     client_name: string,
     *     project_key: string,
     *     unit_rate_cents: int,
     *     tax_rate_bps: int,
     *     issue_days_ago: int,
     *     due_in_days: int,
     *     sent_days_ago: int|null,
     *     paid_days_ago: int|null,
     *     notes: string|null,
     *     entries: list<array{description: string, minutes: int, days_ago: int, user_email: string}>,
     * }  $spec
     */
    private function seedInvoice(array $spec): void
    {
        if (Invoice::query()->where('invoice_number', $spec['number'])->exists()) {
            return;
        }

        $team = Team::query()->where('name', $spec['team_name'])->first();
        $client = Client::query()->where('name', $spec['client_name'])->first();
        $project = Project::query()->where('key', $spec['project_key'])->first();
        $creator = User::query()->where('email', 'admin@example.com')->first()
            ?? User::query()->orderBy('id')->first();

        if ($team === null || $client === null || $project === null || $creator === null) {
            return;
        }

        // Integer-cent math: minutes are converted with exact division so the
        // line items always sum up to the invoice subtotal.
        $subtotalCents = 0;

        foreach ($spec['entries'] as $entry) {
            $subtotalCents += intdiv($entry['minutes'] * $spec['unit_rate_cents'], 60);
        }

        $taxCents = intdiv($subtotalCents * $spec['tax_rate_bps'], 10000);
        $totalCents = $subtotalCents + $taxCents;

        $invoice = Invoice::firstOrCreate(
            ['invoice_number' => $spec['number']],
            [
                'team_id' => $team->getKey(),
                'client_id' => $client->getKey(),
                'project_id' => $project->getKey(),
                'created_by_id' => $creator->getKey(),
                'status' => $spec['status'],
                'issue_date' => now()->subDays($spec['issue_days_ago'])->toDateString(),
                'due_date' => now()->addDays($spec['due_in_days'])->toDateString(),
                'tax_rate_bps' => $spec['tax_rate_bps'],
                'subtotal_cents' => $subtotalCents,
                'tax_cents' => $taxCents,
                'total_cents' => $totalCents,
                'notes' => $spec['notes'],
                'sent_at' => $spec['sent_days_ago'] === null ? null : now()->subDays($spec['sent_days_ago'])->setTime(9, 30),
                'paid_at' => $spec['paid_days_ago'] === null ? null : now()->subDays($spec['paid_days_ago'])->setTime(14, 0),
            ],
        );

        foreach ($spec['entries'] as $index => $entry) {
            $startedAt = now()->subDays($entry['days_ago'])->setTime(9, 0);
            $endedAt = (clone $startedAt)->modify("+{$entry['minutes']} minutes");
            $user = User::query()->where('email', $entry['user_email'])->first() ?? $creator;

            $timeEntry = TimeEntry::firstOrCreate(
                ['description' => $entry['description']],
                [
                    'user_id' => $user->getKey(),
                    'project_id' => $project->getKey(),
                    'task_id' => null,
                    'started_at' => $startedAt,
                    'ended_at' => $endedAt,
                    'duration_seconds' => $entry['minutes'] * 60,
                    'is_billable' => true,
                    'invoice_id' => $invoice->getKey(),
                ],
            );

            InvoiceItem::firstOrCreate(
                ['invoice_id' => $invoice->getKey(), 'time_entry_id' => $timeEntry->getKey()],
                [
                    'description' => $entry['description'],
                    'quantity_minutes' => $entry['minutes'],
                    'unit_rate_cents' => $spec['unit_rate_cents'],
                    'amount_cents' => intdiv($entry['minutes'] * $spec['unit_rate_cents'], 60),
                    'position' => $index + 1,
                ],
            );
        }
    }

    /**
     * Paid and sent invoices referencing already-delivered work, plus a draft
     * for in-flight effort. Rates match the project/client rates configured
     * by ClientSeeder (PORT bills at 13500, API at Globex's default 15000).
     *
     * @return list<array{
     *     number: string,
     *     status: InvoiceStatus,
     *     team_name: string,
     *     client_name: string,
     *     project_key: string,
     *     unit_rate_cents: int,
     *     tax_rate_bps: int,
     *     issue_days_ago: int,
     *     due_in_days: int,
     *     sent_days_ago: int|null,
     *     paid_days_ago: int|null,
     *     notes: string|null,
     *     entries: list<array{description: string, minutes: int, days_ago: int, user_email: string}>,
     * }>
     */
    private function invoiceData(): array
    {
        return [
            [
                'number' => 'INV-2026-0001',
                'status' => InvoiceStatus::Paid,
                'team_name' => 'Platform Engineering',
                'client_name' => 'Acme Corporation',
                'project_key' => 'PORT',
                'unit_rate_cents' => 13500,
                'tax_rate_bps' => 1000,
                'issue_days_ago' => 40,
                'due_in_days' => -10,
                'sent_days_ago' => 40,
                'paid_days_ago' => 12,
                'notes' => 'Thank you for your business. Net 30 payment terms apply.',
                'entries' => [
                    ['description' => 'Portal onboarding analytics dashboard', 'minutes' => 180, 'days_ago' => 35, 'user_email' => 'admin@example.com'],
                    ['description' => 'Billing summary page polish', 'minutes' => 120, 'days_ago' => 33, 'user_email' => 'editor@example.com'],
                ],
            ],
            [
                'number' => 'INV-2026-0002',
                'status' => InvoiceStatus::Sent,
                'team_name' => 'Growth & Analytics',
                'client_name' => 'Globex Inc',
                'project_key' => 'API',
                'unit_rate_cents' => 15000,
                'tax_rate_bps' => 1000,
                'issue_days_ago' => 15,
                'due_in_days' => 15,
                'sent_days_ago' => 15,
                'paid_days_ago' => null,
                'notes' => 'Payment due within 30 days per the master services agreement.',
                'entries' => [
                    ['description' => 'Webhook retry queue hardening', 'minutes' => 240, 'days_ago' => 20, 'user_email' => 'admin@example.com'],
                    ['description' => 'OpenAPI v2 spec generation', 'minutes' => 90, 'days_ago' => 18, 'user_email' => 'editor@example.com'],
                ],
            ],
            [
                'number' => 'INV-2026-0003',
                'status' => InvoiceStatus::Draft,
                'team_name' => 'Platform Engineering',
                'client_name' => 'Acme Corporation',
                'project_key' => 'PORT',
                'unit_rate_cents' => 13500,
                'tax_rate_bps' => 1000,
                'issue_days_ago' => 0,
                'due_in_days' => 30,
                'sent_days_ago' => null,
                'paid_days_ago' => null,
                'notes' => null,
                'entries' => [
                    ['description' => 'Notification center deep-link implementation', 'minutes' => 150, 'days_ago' => 5, 'user_email' => 'admin@example.com'],
                ],
            ],
        ];
    }
}
