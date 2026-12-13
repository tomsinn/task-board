<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;

/**
 * Seed an editor with a team, project, client (100.00/hour), two unbilled
 * one-hour entries, and one non-billable entry that must stay out of the
 * invoice generator.
 *
 * @return array{user: User, team: Team, project: Project, client: Client, workshop: TimeEntry, implementation: TimeEntry, internal: TimeEntry}
 */
function invoicingFixture(): array
{
    $user = createUserWithRole('editor');

    $team = Team::factory()->create(['name' => 'Billing Team']);
    $team->users()->attach($user);

    $project = Project::factory()->create([
        'name' => 'Consulting',
        'key' => 'CONS',
    ]);
    $project->teams()->attach($team);

    $client = Client::factory()->create([
        'team_id' => $team->id,
        'company_name' => 'Acme Corporation',
        'default_hourly_rate_cents' => 10_000,
    ]);

    $workshop = TimeEntry::factory()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'description' => 'Discovery workshop',
        'started_at' => now()->subHours(2),
        'ended_at' => now()->subHours(1),
        'duration_seconds' => 3600,
        'invoice_id' => null,
    ]);

    $implementation = TimeEntry::factory()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'description' => 'Implementation sprint',
        'started_at' => now()->subHours(1),
        'ended_at' => now(),
        'duration_seconds' => 3600,
        'invoice_id' => null,
    ]);

    $internal = TimeEntry::factory()->nonBillable()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'description' => 'Internal sync',
        'invoice_id' => null,
    ]);

    return [
        'user' => $user,
        'team' => $team,
        'project' => $project,
        'client' => $client,
        'workshop' => $workshop,
        'implementation' => $implementation,
        'internal' => $internal,
    ];
}

test('editor can generate an invoice from unbilled time entries', function (): void {
    $fixture = invoicingFixture();

    $this->actingAs($fixture['user']);

    visit('/invoices')
        ->click('@generate-invoice-button')
        ->assertPresent('#invoice-client')
        ->click('#invoice-client')
        ->click('[role="option"]:has-text("Acme Corporation")')
        ->click('label:has-text("Discovery workshop") button[role="checkbox"]')
        ->click('label:has-text("Implementation sprint") button[role="checkbox"]')
        ->click('@generate-invoice-submit')
        // The dialog closes once the generate request has been
        // processed, which guarantees the invoice exists before we
        // query it.
        ->assertMissing('@generate-invoice-submit');

    $invoice = Invoice::query()
        ->where('created_by_id', $fixture['user']->id)
        ->latest('id')
        ->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->team_id)->toBe($fixture['team']->id)
        ->and($invoice->client_id)->toBe($fixture['client']->id)
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->subtotal_cents)->toBe(20_000)
        ->and($invoice->tax_cents)->toBe(0)
        ->and($invoice->total_cents)->toBe(20_000);

    expect($fixture['workshop']->fresh()->invoice_id)->toBe($invoice->id)
        ->and($fixture['implementation']->fresh()->invoice_id)->toBe($invoice->id)
        ->and($fixture['internal']->fresh()->invoice_id)->toBeNull();
});

test('generated invoice applies the tax rate to the subtotal', function (): void {
    $fixture = invoicingFixture();

    $this->actingAs($fixture['user']);

    visit('/invoices')
        ->click('@generate-invoice-button')
        ->assertPresent('#invoice-client')
        ->click('#invoice-client')
        ->click('[role="option"]:has-text("Acme Corporation")')
        ->click('label:has-text("Discovery workshop") button[role="checkbox"]')
        ->click('label:has-text("Implementation sprint") button[role="checkbox"]')
        ->type('#invoice-tax', '10')
        ->click('@generate-invoice-submit')
        ->assertMissing('@generate-invoice-submit');

    $invoice = Invoice::query()->latest('id')->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->tax_rate_bps)->toBe(1_000)
        ->and($invoice->subtotal_cents)->toBe(20_000)
        ->and($invoice->tax_cents)->toBe(2_000)
        ->and($invoice->total_cents)->toBe(22_000);
});
