<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Enums\SprintStatus;
use App\Models\Client;
use App\Models\Epic;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubtask;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WikiPage;
use Database\Seeders\DatabaseSeeder;

it('seeds all workspace modules idempotently without duplicating records on repeat runs', function (): void {
    $this->seed(DatabaseSeeder::class);

    $firstRunCounts = [
        'users' => User::count(),
        'teams' => Team::count(),
        'projects' => Project::count(),
        'clients' => Client::count(),
        'epics' => Epic::count(),
        'tasks' => Task::count(),
        'sprints' => Sprint::count(),
        'subtasks' => TaskSubtask::count(),
        'comments' => TaskComment::count(),
        'invoices' => Invoice::count(),
        'invoice_items' => InvoiceItem::count(),
        'time_entries' => TimeEntry::count(),
        'wiki_pages' => WikiPage::count(),
    ];

    expect($firstRunCounts['users'])->toBe(30)
        ->and($firstRunCounts['sprints'])->toBe(6)
        ->and($firstRunCounts['subtasks'])->toBe(18)
        ->and($firstRunCounts['comments'])->toBe(9)
        ->and($firstRunCounts['invoices'])->toBe(30)
        ->and($firstRunCounts['wiki_pages'])->toBe(7)
        ->and($firstRunCounts['time_entries'])->toBeGreaterThan(100)
        ->and(User::where('email', 'viewer@example.com')->first()?->hasRole('viewer'))->toBeTrue()
        ->and(Sprint::where('status', SprintStatus::Active)->count())->toBe(2)
        ->and(Invoice::where('status', InvoiceStatus::Paid)->exists())->toBeTrue()
        ->and(Invoice::where('status', InvoiceStatus::Sent)->exists())->toBeTrue()
        ->and(Invoice::where('status', InvoiceStatus::Draft)->exists())->toBeTrue()
        ->and(TimeEntry::unbilled()->count())->toBeGreaterThan(0);

    // Run the full DatabaseSeeder a second time to verify idempotency.
    $this->seed(DatabaseSeeder::class);

    expect([
        'users' => User::count(),
        'teams' => Team::count(),
        'projects' => Project::count(),
        'clients' => Client::count(),
        'epics' => Epic::count(),
        'tasks' => Task::count(),
        'sprints' => Sprint::count(),
        'subtasks' => TaskSubtask::count(),
        'comments' => TaskComment::count(),
        'invoices' => Invoice::count(),
        'invoice_items' => InvoiceItem::count(),
        'time_entries' => TimeEntry::count(),
        'wiki_pages' => WikiPage::count(),
    ])->toBe($firstRunCounts);
});

it('maintains exact integer-cent invoice totals across all seeded invoices', function (): void {
    $this->seed(DatabaseSeeder::class);

    Invoice::with('items')->get()->each(function (Invoice $invoice): void {
        $itemsSum = (int) $invoice->items->sum('amount_cents');
        $expectedTax = intdiv($itemsSum * $invoice->tax_rate_bps, 10000);

        expect($invoice->subtotal_cents)->toBe($itemsSum)
            ->and($invoice->tax_cents)->toBe($expectedTax)
            ->and($invoice->total_cents)->toBe($itemsSum + $expectedTax);
    });
});
