<?php

declare(strict_types=1);

use App\Actions\Invoicing\GenerateNextInvoiceNumberAction;
use App\Actions\Invoicing\TransitionInvoiceStatusAction;
use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Create a team with a project and a client, attaching the given members.
 *
 * @return array{team: Team, project: Project, client: Client}
 */
function invoicingTeamContext(User ...$members): array
{
    $team = Team::factory()->create();
    $team->users()->attach(collect($members)->pluck('id'));

    $project = Project::factory()->create();
    $project->teams()->attach($team);

    $client = Client::factory()->create(['team_id' => $team->getKey()]);

    return ['team' => $team, 'project' => $project, 'client' => $client];
}

/**
 * Create a completed billable time entry on the given project.
 */
function invoicingEntry(Project $project, int $durationSeconds, ?string $description = null): TimeEntry
{
    return TimeEntry::factory()->create([
        'project_id' => $project->getKey(),
        'started_at' => '2026-12-08 09:00:00',
        'duration_seconds' => $durationSeconds,
        'is_billable' => true,
        'description' => $description,
    ]);
}

test('a team member can create and update a client', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $this->actingAs($user)->post(route('clients.store'), [
        'team_id' => $context['team']->getKey(),
        'name' => 'Acme Corp',
        'email' => 'billing@acme.test',
        'default_hourly_rate_cents' => 15000,
        'currency' => 'USD',
    ])->assertRedirect();

    $client = Client::query()->where('name', 'Acme Corp')->firstOrFail();

    expect($client->team_id)->toBe($context['team']->getKey())
        ->and($client->email)->toBe('billing@acme.test')
        ->and($client->default_hourly_rate_cents)->toBe(15000);

    $this->actingAs($user)->patch(route('clients.update', $client), [
        'name' => 'Acme Corporation',
        'default_hourly_rate_cents' => 17500,
    ])->assertRedirect();

    $client->refresh();

    expect($client->name)->toBe('Acme Corporation')
        ->and($client->default_hourly_rate_cents)->toBe(17500);
});

test('a user cannot manage clients of a team they do not belong to', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext();

    $this->actingAs($user)->post(route('clients.store'), [
        'team_id' => $context['team']->getKey(),
        'name' => 'Intruder Inc',
    ])->assertForbidden();

    $this->actingAs($user)->patch(route('clients.update', $context['client']), [
        'name' => 'Hijacked',
    ])->assertForbidden();

    $this->actingAs($user)->delete(route('clients.destroy', $context['client']))->assertForbidden();
});

test('generating an invoice calculates exact cent totals from unbilled entries', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);
    [$team, $project, $client] = [$context['team'], $context['project'], $context['client']];

    $entryOne = invoicingEntry($project, 5400, 'Discovery workshop'); // 90 minutes
    $entryTwo = invoicingEntry($project, 2700, 'Implementation'); // 45 minutes

    // Client default rate: 12000 cents/hour.
    $client->update(['default_hourly_rate_cents' => 12000]);

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $team->getKey(),
        'client_id' => $client->getKey(),
        'project_id' => $project->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'tax_rate_bps' => 500,
        'time_entry_ids' => [$entryOne->getKey(), $entryTwo->getKey()],
        'notes' => 'Thank you for your business',
    ])->assertRedirect();

    $invoice = Invoice::query()->sole();
    $items = $invoice->items()->orderBy('position')->get();

    // 90 min + 45 min at 12000/h => 18000 + 9000 = 27000 subtotal.
    // Tax at 500 bps => 1350. Total => 28350.
    expect($invoice->invoice_number)->toBe(sprintf('INV-%d-0001', now()->year))
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->subtotal_cents)->toBe(27000)
        ->and($invoice->tax_cents)->toBe(1350)
        ->and($invoice->total_cents)->toBe(28350)
        ->and($invoice->issue_date->toDateString())->toBe('2026-12-10')
        ->and($invoice->due_date->toDateString())->toBe('2026-12-24')
        ->and($items)->toHaveCount(2)
        ->and($items[0]->amount_cents)->toBe(18000)
        ->and($items[0]->quantity_minutes)->toBe(90)
        ->and($items[1]->amount_cents)->toBe(9000)
        ->and($entryOne->refresh()->invoice_id)->toBe($invoice->getKey())
        ->and($entryTwo->refresh()->invoice_id)->toBe($invoice->getKey());
});

test('generating an invoice honours the hourly rate override', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $entry = invoicingEntry($context['project'], 3600); // 60 minutes

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'hourly_rate_cents' => 20000,
        'time_entry_ids' => [$entry->getKey()],
    ])->assertRedirect();

    $invoice = Invoice::query()->sole();

    expect($invoice->subtotal_cents)->toBe(20000)
        ->and($invoice->total_cents)->toBe(20000)
        ->and($invoice->items()->sole()->unit_rate_cents)->toBe(20000);
});

test('invoice numbers increment sequentially per team', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $first = invoicingEntry($context['project'], 600);
    $second = invoicingEntry($context['project'], 600);

    $payload = [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
    ];

    $this->actingAs($user)->post(route('invoices.generate'), $payload + ['time_entry_ids' => [$first->getKey()]])->assertRedirect();
    $this->actingAs($user)->post(route('invoices.generate'), $payload + ['time_entry_ids' => [$second->getKey()]])->assertRedirect();

    expect(Invoice::query()->orderBy('id')->pluck('invoice_number')->all())
        ->toBe([
            sprintf('INV-%d-0001', now()->year),
            sprintf('INV-%d-0002', now()->year),
        ]);
});

test('time entries cannot be billed twice', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $entry = invoicingEntry($context['project'], 3600);

    $payload = [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'time_entry_ids' => [$entry->getKey()],
    ];

    $this->actingAs($user)->post(route('invoices.generate'), $payload)->assertRedirect();

    $this->actingAs($user)->post(route('invoices.generate'), $payload)
        ->assertSessionHasErrors('time_entry_ids');

    expect(Invoice::query()->count())->toBe(1);
});

test('running and non-billable time entries cannot be invoiced', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $running = TimeEntry::factory()->running()->create(['project_id' => $context['project']->getKey()]);
    $nonBillable = invoicingEntry($context['project'], 3600);
    $nonBillable->forceFill(['is_billable' => false])->save();

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'time_entry_ids' => [$running->getKey(), $nonBillable->getKey()],
    ])->assertSessionHasErrors('time_entry_ids');

    expect(Invoice::query()->count())->toBe(0);
});

test('invoice status transitions follow the lifecycle', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);
    $invoice = Invoice::factory()->create(['team_id' => $context['team']->getKey()]);

    // Draft -> Sent.
    $this->actingAs($user)->patch(route('invoices.status.update', $invoice), ['status' => 'sent'])->assertRedirect();
    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Sent)
        ->and($invoice->sent_at)->not->toBeNull()
        ->and($invoice->paid_at)->toBeNull();

    // Sent -> Paid.
    $this->actingAs($user)->patch(route('invoices.status.update', $invoice), ['status' => 'paid'])->assertRedirect();
    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->paid_at)->not->toBeNull();

    // Paid invoices cannot transition further.
    expect(fn () => app(TransitionInvoiceStatusAction::class)->execute($invoice, InvoiceStatus::Void))
        ->toThrow(InvalidArgumentException::class);
});

test('draft invoices can be voided but sent invoices cannot be deleted', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);
    $draft = Invoice::factory()->create(['team_id' => $context['team']->getKey()]);
    $sent = Invoice::factory()->sent()->create(['team_id' => $context['team']->getKey()]);

    $this->actingAs($user)->patch(route('invoices.status.update', $draft), ['status' => 'void'])->assertRedirect();
    expect($draft->refresh()->status)->toBe(InvoiceStatus::Void);

    // Sent invoices cannot be deleted.
    $this->actingAs($user)->delete(route('invoices.destroy', $sent))->assertForbidden();
    expect(Invoice::find($sent->getKey()))->not->toBeNull();
});

test('deleting a draft invoice returns its time entries to the unbilled pool', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $entry = invoicingEntry($context['project'], 3600);

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'time_entry_ids' => [$entry->getKey()],
    ])->assertRedirect();

    $invoice = Invoice::query()->sole();

    $this->actingAs($user)->delete(route('invoices.destroy', $invoice))->assertRedirect();

    expect(Invoice::find($invoice->getKey()))->toBeNull()
        ->and(TimeEntry::query()->unbilled()->whereKey($entry->getKey())->exists())->toBeTrue()
        ->and($entry->refresh()->invoice_id)->toBeNull();
});

test('the invoicing overview only shows invoices from teams the user belongs to', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    Invoice::factory()->create(['team_id' => $context['team']->getKey()]);
    Invoice::factory()->create(); // other team

    $this->actingAs($user)->get(route('invoices.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invoices/index', false)
            ->has('invoices', 1)
            ->has('clients', 1)
            ->where('invoices.0.team_id', $context['team']->getKey()));
});

test('a user cannot generate an invoice for another team', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext();
    $entry = invoicingEntry($context['project'], 3600);

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'time_entry_ids' => [$entry->getKey()],
    ])->assertForbidden();

    expect(Invoice::query()->count())->toBe(0);
});

test('the invoicing index rejects invalid filters', function (): void {
    $user = createUserWithRole('editor');
    invoicingTeamContext($user);

    $this->actingAs($user)->get(route('invoices.index', ['status' => 'not-a-status']))
        ->assertSessionHasErrors('status');

    $this->actingAs($user)->get(route('invoices.index', ['team_id' => 999999]))
        ->assertSessionHasErrors('team_id');

    $this->actingAs($user)->get(route('invoices.index', ['week' => 'not-a-date']))
        ->assertSessionHasErrors('week');
});

test('the invoicing index filters invoices by issue date week', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);

    $weekStart = CarbonImmutable::parse('2026-12-10')->startOfWeek();

    $inWeek = Invoice::factory()->create([
        'team_id' => $context['team']->getKey(),
        'issue_date' => '2026-12-10',
    ]);
    Invoice::factory()->create([
        'team_id' => $context['team']->getKey(),
        'issue_date' => '2026-12-21',
    ]);

    $this->actingAs($user)->get(route('invoices.index', ['week' => '2026-12-10']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invoices/index', false)
            ->has('invoices', 1)
            ->where('invoices.0.id', $inWeek->getKey())
            ->where('week_start', $weekStart->toDateString())
            ->where('week_end', $weekStart->endOfWeek()->toDateString()));

    $this->actingAs($user)->get(route('invoices.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invoices/index', false)
            ->has('invoices', 2)
            ->where('week_start', null)
            ->where('week_end', null));
});

test('the invoice number generator pads sequences to four digits', function (): void {
    $context = invoicingTeamContext();
    $generator = app(GenerateNextInvoiceNumberAction::class);

    expect($generator->execute((int) $context['team']->getKey()))
        ->toBe(sprintf('INV-%d-0001', now()->year));

    Invoice::factory()->create([
        'team_id' => $context['team']->getKey(),
        'invoice_number' => sprintf('INV-%d-0041', now()->year),
    ]);

    expect($generator->execute((int) $context['team']->getKey()))
        ->toBe(sprintf('INV-%d-0042', now()->year));
});

test('validation fails when the due date precedes the issue date', function (): void {
    $user = createUserWithRole('editor');
    $context = invoicingTeamContext($user);
    $entry = invoicingEntry($context['project'], 3600);

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-01',
        'time_entry_ids' => [$entry->getKey()],
    ])->assertSessionHasErrors('due_date');

    expect(Invoice::query()->count())->toBe(0);
});
