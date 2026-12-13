<?php

declare(strict_types=1);

use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Models\Client;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given admin role exists.
 */
function clientAdminRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

it('redirects guests from the clients admin page to the panel login', function (): void {
    $this->get('/admin/clients')
        ->assertRedirect(route('filament.admin.auth.login'));
});

it('forbids non-admin users from the clients admin page', function (): void {
    clientAdminRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');

    $this->actingAs($user)
        ->get('/admin/clients')
        ->assertForbidden();
});

it('renders the clients list with team and rate details', function (): void {
    clientAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $team = Team::factory()->create(['name' => 'Billing Crew']);
    Client::factory()->for($team)->withRate(15000)->create(['name' => 'Acme Corp']);

    $this->actingAs($admin)
        ->get('/admin/clients')
        ->assertOk()
        ->assertSee('Acme Corp')
        ->assertSee('Billing Crew')
        ->assertSee('$150.00');
});

it('creates a client from the admin panel', function (): void {
    clientAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $team = Team::factory()->create();

    $this->actingAs($admin);

    Livewire::test(CreateClient::class)
        ->fillForm([
            'team_id' => $team->getKey(),
            'name' => 'Globex Inc',
            'email' => 'billing@globex.test',
            'default_hourly_rate_cents' => '175.00',
            'currency' => 'EUR',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $client = Client::query()->where('name', 'Globex Inc')->sole();

    expect($client->team_id)->toBe($team->getKey())
        ->and($client->email)->toBe('billing@globex.test')
        ->and($client->default_hourly_rate_cents)->toBe(17500)
        ->and($client->currency)->toBe('EUR');
});

it('displays the stored hourly rate in dollars on the client edit form', function (): void {
    clientAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $client = Client::factory()->withRate(12550)->create();

    $this->actingAs($admin);

    Livewire::test(EditClient::class, ['record' => $client->getKey()])
        ->assertFormSet(['default_hourly_rate_cents' => '125.50']);
});

it('updates a client from the admin panel', function (): void {
    clientAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $client = Client::factory()->create(['name' => 'Initech']);

    $this->actingAs($admin);

    Livewire::test(EditClient::class, ['record' => $client->getKey()])
        ->fillForm([
            'name' => 'Initech LLC',
            'default_hourly_rate_cents' => '200.00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $client->refresh();

    expect($client->name)->toBe('Initech LLC')
        ->and($client->default_hourly_rate_cents)->toBe(20000);
});

it('deletes a client from the admin panel', function (): void {
    clientAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $client = Client::factory()->create();

    $this->actingAs($admin);

    Livewire::test(EditClient::class, ['record' => $client->getKey()])
        ->callAction('delete');

    $this->assertModelMissing($client);
});
