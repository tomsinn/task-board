<?php

declare(strict_types=1);

use App\Actions\TimeTracking\CreateManualTimeEntryAction;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('an entry is running while it has no end time', function (): void {
    $running = TimeEntry::factory()->running()->create();
    $completed = TimeEntry::factory()->create(['duration_seconds' => 600]);

    expect($running->isRunning())->toBeTrue()
        ->and($running->ended_at)->toBeNull()
        ->and($completed->isRunning())->toBeFalse()
        ->and($completed->ended_at)->not->toBeNull();
});

test('the unbilled scope keeps only completed billable entries without an invoice', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $invoice = Invoice::factory()->create();

    $billable = TimeEntry::factory()->for($user)->for($project)->create();
    $running = TimeEntry::factory()->running()->for($user)->for($project)->create();
    $nonBillable = TimeEntry::factory()->nonBillable()->for($user)->for($project)->create();
    $billed = TimeEntry::factory()->for($user)->for($project)->create([
        'invoice_id' => $invoice->getKey(),
    ]);

    expect(TimeEntry::query()->unbilled()->pluck('id')->all())->toBe([$billable->getKey()])
        ->and(TimeEntry::query()->unbilled()->where('id', $running->getKey())->exists())->toBeFalse()
        ->and(TimeEntry::query()->unbilled()->where('id', $nonBillable->getKey())->exists())->toBeFalse()
        ->and(TimeEntry::query()->unbilled()->where('id', $billed->getKey())->exists())->toBeFalse();
});

test('manual entries end exactly the duration after they start', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->create();

    $entry = app(CreateManualTimeEntryAction::class)->execute($user, $project, [
        'started_at' => '2026-12-01 09:00:00',
        'duration_seconds' => 1800,
        'is_billable' => true,
    ]);

    expect($entry->duration_seconds)->toBe(1800)
        ->and($entry->started_at?->toDateTimeString())->toBe('2026-12-01 09:00:00')
        ->and($entry->ended_at?->toDateTimeString())->toBe('2026-12-01 09:30:00')
        ->and($entry->isRunning())->toBeFalse();
});
