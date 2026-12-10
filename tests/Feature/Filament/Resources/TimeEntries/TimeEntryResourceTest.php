<?php

declare(strict_types=1);

use App\Filament\Resources\TimeEntries\Pages\EditTimeEntry;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given role exists.
 */
function timeEntryAdminRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

it('redirects guests from the time entries admin page to the panel login', function (): void {
    $this->get('/admin/time-entries')
        ->assertRedirect(route('filament.admin.auth.login'));
});

it('forbids non-admin users from the time entries admin page', function (): void {
    timeEntryAdminRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');

    $this->actingAs($user)
        ->get('/admin/time-entries')
        ->assertForbidden();
});

it('renders the time entries list with entry details', function (): void {
    timeEntryAdminRole('admin');
    $admin = User::factory()->create(['name' => 'Ada Tracked']);
    $admin->assignRole('admin');

    $trackedUser = User::factory()->create(['name' => 'Gus Timekeeper']);
    $project = Project::factory()->create(['name' => 'Atlas Migration']);
    TimeEntry::factory()->for($trackedUser)->for($project)->create([
        'description' => 'Refining the import pipeline',
    ]);

    $this->actingAs($admin)
        ->get('/admin/time-entries')
        ->assertOk()
        ->assertSee('Atlas Migration')
        ->assertSee('Gus Timekeeper');
});

it('renders the edit page for a time entry', function (): void {
    timeEntryAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $entry = TimeEntry::factory()->create();

    $this->actingAs($admin)
        ->get("/admin/time-entries/{$entry->getKey()}/edit")
        ->assertOk();
});

it('deletes a time entry from the admin panel', function (): void {
    timeEntryAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $entry = TimeEntry::factory()->create();

    $this->actingAs($admin);

    Livewire::test(EditTimeEntry::class, ['record' => $entry->getKey()])
        ->callAction('delete');

    $this->assertModelMissing($entry);
});
