<?php

declare(strict_types=1);

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

it('renders a permission card for every module when editing a user', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create();
    $user->assignRole('viewer');

    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->assertSee('Panel Access')
        ->assertSee('Users')
        ->assertSee('Posts')
        ->assertSee('Teams')
        ->assertSee('Projects')
        ->assertSee('Epics')
        ->assertSee('Tasks')
        ->assertSee('Board')
        ->assertSee('Sprints')
        ->assertSee('Time Entries')
        ->assertSee('Clients')
        ->assertSee('Invoices')
        ->assertSee('Wiki');
});

it('persists direct permissions across all modules when editing a user', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create();
    $user->assignRole('viewer');

    $tasksCreate = Permission::query()->where('name', 'tasks.create')->sole();
    $invoicesView = Permission::query()->where('name', 'invoices.view')->sole();
    $wikiDelete = Permission::query()->where('name', 'wiki.delete')->sole();

    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'permissions_tasks' => [(string) $tasksCreate->getKey()],
            'permissions_invoices' => [(string) $invoicesView->getKey()],
            'permissions_wiki' => [(string) $wikiDelete->getKey()],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $user->refresh();

    expect($user->hasPermissionTo('tasks.create'))->toBeTrue()
        ->and($user->hasPermissionTo('invoices.view'))->toBeTrue()
        ->and($user->hasPermissionTo('wiki.delete'))->toBeTrue()
        ->and($user->hasPermissionTo('invoices.delete'))->toBeFalse();
});

it('persists selected permissions across all modules when creating a user', function (): void {
    $viewer = Role::query()->where('name', 'viewer')->sole();

    $clientsView = Permission::query()->where('name', 'clients.view')->sole();
    $boardManage = Permission::query()->where('name', 'board.manage')->sole();

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Permission Picker',
            'email' => 'picker@example.com',
            'password' => 'Secret123!',
            'roles' => [(string) $viewer->getKey()],
            'permissions_clients' => [(string) $clientsView->getKey()],
            'permissions_board' => [(string) $boardManage->getKey()],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::query()->where('email', 'picker@example.com')->sole();

    expect($user->hasPermissionTo('clients.view'))->toBeTrue()
        ->and($user->hasPermissionTo('board.manage'))->toBeTrue()
        ->and($user->hasPermissionTo('clients.delete'))->toBeFalse();
});

it('renders a permission card for every module when editing a role', function (): void {
    $role = Role::query()->where('name', 'editor')->sole();

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('Panel Access')
        ->assertSee('Users')
        ->assertSee('Posts')
        ->assertSee('Teams')
        ->assertSee('Projects')
        ->assertSee('Epics')
        ->assertSee('Tasks')
        ->assertSee('Board')
        ->assertSee('Sprints')
        ->assertSee('Time Entries')
        ->assertSee('Clients')
        ->assertSee('Invoices')
        ->assertSee('Wiki');
});

it('persists role permissions across all modules when editing a role', function (): void {
    $role = Role::query()->where('name', 'member')->sole();

    $panelAccess = Permission::query()->where('name', 'panel.access')->sole();
    $usersEdit = Permission::query()->where('name', 'users.edit')->sole();

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->fillForm([
            'permissions_panel' => [(string) $panelAccess->getKey()],
            'permissions_users' => [(string) $usersEdit->getKey()],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $role->refresh();

    expect($role->hasPermissionTo('panel.access'))->toBeTrue()
        ->and($role->hasPermissionTo('users.edit'))->toBeTrue()
        ->and($role->hasPermissionTo('posts.view'))->toBeTrue()
        ->and($role->hasPermissionTo('users.delete'))->toBeFalse();
});
