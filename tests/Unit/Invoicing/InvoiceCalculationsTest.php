<?php

declare(strict_types=1);

use App\Actions\Invoicing\GenerateInvoiceFromTimeEntriesAction;
use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Create a team, a client with the given default hourly rate, a project
 * attached to the team with the given hourly rate, and a user, ready
 * for invoicing.
 *
 * @return array{0: Team, 1: Client, 2: Project, 3: User}
 */
function invoicingWorkspace(?int $projectRateCents = null, int $clientRateCents = 10000): array
{
    $team = Team::factory()->create();
    $client = Client::factory()->for($team)->withRate($clientRateCents)->create();
    $project = Project::factory()->create(['hourly_rate_cents' => $projectRateCents]);
    $project->teams()->attach($team);

    return [$team, $client, $project, User::factory()->create()];
}

/**
 * Create a completed billable time entry with the given duration in seconds.
 */
function billableEntry(Project $project, User $user, int $durationSeconds, string $description): TimeEntry
{
    return TimeEntry::factory()->for($user)->for($project)->create([
        'started_at' => '2026-12-01 09:00:00',
        'duration_seconds' => $durationSeconds,
        'description' => $description,
    ]);
}

test('bills fractional time entries rounded to whole minutes and cents', function (): void {
    [$team, $client, $project, $user] = invoicingWorkspace();

    $seventeen = billableEntry($project, $user, 17 * 60, '17 minutes');
    $fortyFive = billableEntry($project, $user, 45 * 60, '45 minutes');
    $ninety = billableEntry($project, $user, 90 * 60, '90 minutes');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $seventeen->getKey(), (int) $fortyFive->getKey(), (int) $ninety->getKey()],
        [],
    );

    // 17 min @ 10000 = 2833.33 -> 2833, 45 min = 7500, 90 min = 15000.
    $sorted = $invoice->items->sortBy('description');

    expect($sorted->pluck('quantity_minutes')->all())->toBe([17, 45, 90])
        ->and($sorted->pluck('unit_rate_cents')->all())->toBe([10000, 10000, 10000])
        ->and($sorted->pluck('amount_cents')->all())->toBe([2833, 7500, 15000])
        ->and($invoice->subtotal_cents)->toBe(25333)
        ->and($invoice->tax_cents)->toBe(0)
        ->and($invoice->total_cents)->toBe(25333);

    expect(TimeEntry::query()->unbilled()->count())->toBe(0);
});
test('applies basis-point tax rounding to the subtotal', function (int $taxRateBps, int $expectedTaxCents, int $expectedTotalCents): void {
    [$team, $client, $project, $user] = invoicingWorkspace();
    $entry = billableEntry($project, $user, 17 * 60, '17 minutes');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $entry->getKey()],
        ['tax_rate_bps' => $taxRateBps],
    );

    // Subtotal 2833: 825 bps -> round(233.7225) = 234; 14975 bps -> round(4242.4175) = 4242.
    expect($invoice->subtotal_cents)->toBe(2833)
        ->and($invoice->tax_cents)->toBe($expectedTaxCents)
        ->and($invoice->total_cents)->toBe($expectedTotalCents);
})->with([
    '825 bps is 8.25 percent' => [825, 234, 3067],
    '14975 bps is 14.975 percent quebec gst and qst' => [14975, 4242, 7075],
]);

test('uses the project hourly rate when billing entries from the invoiced project', function (): void {
    [$team, $client, $project, $user] = invoicingWorkspace(projectRateCents: 12000);
    $entry = billableEntry($project, $user, 90 * 60, '90 minutes');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $entry->getKey()],
        ['project_id' => $project->getKey()],
    );

    expect($invoice->items->first()->unit_rate_cents)->toBe(12000)
        ->and($invoice->items->first()->amount_cents)->toBe(18000)
        ->and($invoice->total_cents)->toBe(18000);
});

test('prefers an explicit hourly rate override over project and client rates', function (): void {
    [$team, $client, $project, $user] = invoicingWorkspace(projectRateCents: 12000);
    $entry = billableEntry($project, $user, 45 * 60, '45 minutes');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $entry->getKey()],
        ['hourly_rate_cents' => 9000],
    );

    expect($invoice->items->first()->unit_rate_cents)->toBe(9000)
        ->and($invoice->items->first()->amount_cents)->toBe(6750);
});

test('falls back to the client default rate when the project has no rate', function (): void {
    [$team, $client, $project, $user] = invoicingWorkspace();
    $entry = billableEntry($project, $user, 60, 'one minute');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $entry->getKey()],
        ['project_id' => $project->getKey()],
    );

    expect($invoice->items->first()->unit_rate_cents)->toBe(10000)
        ->and($invoice->items->first()->amount_cents)->toBe(167);
});

test('skips time entries that round down to zero minutes', function (): void {
    [$team, $client, $project, $user] = invoicingWorkspace();
    $tiny = billableEntry($project, $user, 29, '29 seconds');
    $minute = billableEntry($project, $user, 60, 'one minute');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $tiny->getKey(), (int) $minute->getKey()],
        [],
    );

    expect($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->quantity_minutes)->toBe(1)
        ->and($invoice->items->first()->amount_cents)->toBe(167);
});

test('bills zero amounts when every rate is zero', function (): void {
    [$team, $client, $project, $user] = invoicingWorkspace(clientRateCents: 0);
    $entry = billableEntry($project, $user, 90 * 60, '90 minutes');

    $invoice = app(GenerateInvoiceFromTimeEntriesAction::class)->execute(
        $user,
        $team,
        $client,
        [(int) $entry->getKey()],
        [],
    );

    expect($invoice->items->first()->amount_cents)->toBe(0)
        ->and($invoice->subtotal_cents)->toBe(0)
        ->and($invoice->tax_cents)->toBe(0)
        ->and($invoice->total_cents)->toBe(0);
});
