<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

/**
 * Create a role with the given permissions.
 */
function invoicingPermissionsRole(string $role, array $permissions): Role
{
    $created = Role::findOrCreate($role, 'web');
    $created->syncPermissions($permissions);

    return $created;
}

/**
 * Create a team with a project, a client, and a completed billable time
 * entry, attaching the given members.
 *
 * @return array{team: Team, project: Project, client: Client, entry: TimeEntry}
 */
function invoicingPermissionsContext(User ...$members): array
{
    $team = Team::factory()->create();
    $team->users()->attach(collect($members)->pluck('id'));

    $project = Project::factory()->create();
    $project->teams()->attach($team);

    $client = Client::factory()->create(['team_id' => $team->getKey()]);

    $entry = TimeEntry::factory()->create([
        'project_id' => $project->getKey(),
        'started_at' => '2026-12-08 09:00:00',
        'duration_seconds' => 3600,
        'is_billable' => true,
    ]);

    return ['team' => $team, 'project' => $project, 'client' => $client, 'entry' => $entry];
}

test('a user without invoicing permissions cannot access the invoicing pages', function (): void {
    $user = User::factory()->create();
    $user->assignRole('viewer');
    $context = invoicingPermissionsContext($user);
    $invoice = Invoice::factory()->create(['team_id' => $context['team']->getKey()]);

    $this->actingAs($user)->get(route('invoices.index'))->assertForbidden();
    $this->actingAs($user)->get(route('invoices.show', $invoice))->assertForbidden();
    $this->actingAs($user)->get(route('clients.index'))->assertForbidden();
});

test('a view-only user can browse invoicing pages but cannot mutate anything', function (): void {
    $user = User::factory()->create();
    $user->assignRole(invoicingPermissionsRole('invoicing-viewer', ['clients.view', 'invoices.view']));
    $context = invoicingPermissionsContext($user);
    [$team, $client, $entry] = [$context['team'], $context['client'], $context['entry']];
    $invoice = Invoice::factory()->create(['team_id' => $team->getKey()]);

    $this->actingAs($user)->get(route('invoices.index'))->assertOk();
    $this->actingAs($user)->get(route('invoices.show', $invoice))->assertOk();
    $this->actingAs($user)->get(route('clients.index'))->assertOk();

    $this->actingAs($user)->post(route('clients.store'), [
        'team_id' => $team->getKey(),
        'name' => 'Not Allowed Ltd',
    ])->assertForbidden();

    $this->actingAs($user)->patch(route('clients.update', $client), [
        'name' => 'Hijacked Name',
    ])->assertForbidden();

    $this->actingAs($user)->delete(route('clients.destroy', $client))->assertForbidden();

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $team->getKey(),
        'client_id' => $client->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'time_entry_ids' => [$entry->getKey()],
    ])->assertForbidden();

    $this->actingAs($user)->patch(route('invoices.status.update', $invoice), ['status' => 'sent'])->assertForbidden();

    $this->actingAs($user)->delete(route('invoices.destroy', $invoice))->assertForbidden();

    expect(Client::where('name', 'Not Allowed Ltd')->exists())->toBeFalse()
        ->and($client->refresh()->name)->not->toBe('Hijacked Name')
        ->and(Invoice::find($invoice->getKey()))->not->toBeNull()
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Draft);
});

test('a user who can create and update invoices cannot delete them', function (): void {
    $user = User::factory()->create();
    $user->assignRole(invoicingPermissionsRole('invoicing-biller', ['invoices.create', 'invoices.update']));
    $context = invoicingPermissionsContext($user);
    [$team, $client, $entry] = [$context['team'], $context['client'], $context['entry']];

    $this->actingAs($user)->post(route('invoices.generate'), [
        'team_id' => $team->getKey(),
        'client_id' => $client->getKey(),
        'issue_date' => '2026-12-10',
        'due_date' => '2026-12-24',
        'time_entry_ids' => [$entry->getKey()],
    ])->assertRedirect();

    $invoice = Invoice::query()->sole();

    $this->actingAs($user)->patch(route('invoices.status.update', $invoice), ['status' => 'sent'])->assertRedirect();
    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Sent);

    $draft = Invoice::factory()->create(['team_id' => $team->getKey()]);

    $this->actingAs($user)->delete(route('invoices.destroy', $draft))->assertForbidden();

    expect(Invoice::find($draft->getKey()))->not->toBeNull();
});
