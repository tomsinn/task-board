<?php

declare(strict_types=1);

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given admin role exists.
 */
function projectAdminRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

it('creates a project with an hourly rate entered in dollars', function (): void {
    projectAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);

    Livewire::test(CreateProject::class)
        ->fillForm([
            'name' => 'Billing Overhaul',
            'hourly_rate_cents' => '125.50',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $project = Project::query()->where('name', 'Billing Overhaul')->sole();

    expect($project->hourly_rate_cents)->toBe(12550);
});

it('displays and converts the project hourly rate between dollars and cents on edit', function (): void {
    projectAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $project = Project::factory()->create(['hourly_rate_cents' => 12550]);

    $this->actingAs($admin);

    Livewire::test(EditProject::class, ['record' => $project->getKey()])
        ->assertFormSet(['hourly_rate_cents' => '125.50'])
        ->fillForm([
            'hourly_rate_cents' => '200.00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $project->refresh();

    expect($project->hourly_rate_cents)->toBe(20000);
});
