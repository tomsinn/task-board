<?php

declare(strict_types=1);

use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Grant a user a role and the given permissions.
 */
function grantAccess(User $user, string $role, array $permissions = []): User
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $user->assignRole($role);
    $user->givePermissionTo($permissions);

    return $user;
}

function projectWithTeam(Project $project, Team $team, User ...$users): Project
{
    $project->teams()->attach($team);
    $team->users()->attach(collect($users)->pluck('id'));

    return $project;
}

test('a project has a member when the user shares a team with the project', function (): void {
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    expect($project->hasMember($member))->toBeFalse();

    projectWithTeam($project, $team, $member);

    expect($project->hasMember($member))->toBeTrue()
        ->and($project->hasMember($outsider))->toBeFalse();
});

test('a super admin has full access to every policy', function (): void {
    $user = grantAccess(User::factory()->create(), 'super-admin');
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $epic = Epic::factory()->create();
    $task = Task::factory()->create();

    expect($user->can('viewAny', Project::class))->toBeTrue()
        ->and($user->can('view', $project))->toBeTrue()
        ->and($user->can('update', $project))->toBeTrue()
        ->and($user->can('delete', $project))->toBeTrue()
        ->and($user->can('view', $team))->toBeTrue()
        ->and($user->can('update', $team))->toBeTrue()
        ->and($user->can('delete', $team))->toBeTrue()
        ->and($user->can('view', $epic))->toBeTrue()
        ->and($user->can('update', $epic))->toBeTrue()
        ->and($user->can('delete', $epic))->toBeTrue()
        ->and($user->can('view', $task))->toBeTrue()
        ->and($user->can('update', $task))->toBeTrue()
        ->and($user->can('delete', $task))->toBeTrue();
});

test('an admin has full access without permissions or team membership', function (): void {
    $user = grantAccess(User::factory()->create(), 'admin');
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $epic = Epic::factory()->create();
    $task = Task::factory()->create();

    expect($user->can('view', $project))->toBeTrue()
        ->and($user->can('update', $project))->toBeTrue()
        ->and($user->can('delete', $project))->toBeTrue()
        ->and($user->can('view', $team))->toBeTrue()
        ->and($user->can('view', $epic))->toBeTrue()
        ->and($user->can('delete', $epic))->toBeTrue()
        ->and($user->can('view', $task))->toBeTrue()
        ->and($user->can('update', $task))->toBeTrue()
        ->and($user->can('delete', $task))->toBeTrue();
});

test('an authorized team member can view and manage project resources', function (): void {
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $epic = Epic::factory()->for($project)->create();
    $task = Task::factory()->for($project)->create();
    $user = grantAccess(
        User::factory()->create(),
        'member',
        [
            'teams.view',
            'projects.view',
            'projects.update',
            'epics.view',
            'epics.update',
            'tasks.view',
            'tasks.create',
            'tasks.update',
        ],
    );
    projectWithTeam($project, $team, $user);

    expect($user->can('view', $project))->toBeTrue()
        ->and($user->can('update', $project))->toBeTrue()
        ->and($user->can('view', $team))->toBeTrue()
        ->and($user->can('view', $epic))->toBeTrue()
        ->and($user->can('update', $epic))->toBeTrue()
        ->and($user->can('view', $task))->toBeTrue()
        ->and($user->can('update', $task))->toBeTrue()
        ->and($user->can('create', [Task::class, $project]))->toBeTrue();
});

test('an authorized team member cannot delete without the delete permission', function (): void {
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $task = Task::factory()->for($project)->create();
    $user = grantAccess(User::factory()->create(), 'member', ['tasks.view', 'tasks.update']);
    projectWithTeam($project, $team, $user);

    expect($user->can('update', $task))->toBeTrue()
        ->and($user->can('delete', $task))->toBeFalse();
});

test('a non-member with permissions cannot access project resources', function (): void {
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $epic = Epic::factory()->for($project)->create();
    $task = Task::factory()->for($project)->create();
    $user = grantAccess(
        User::factory()->create(),
        'member',
        ['projects.view', 'projects.update', 'epics.view', 'tasks.view', 'tasks.update', 'tasks.delete'],
    );
    // User is on the team, but the team is not attached to the project.
    $team->users()->attach($user);

    expect($user->can('view', $project))->toBeFalse()
        ->and($user->can('update', $project))->toBeFalse()
        ->and($user->can('view', $epic))->toBeFalse()
        ->and($user->can('view', $task))->toBeFalse()
        ->and($user->can('update', $task))->toBeFalse()
        ->and($user->can('delete', $task))->toBeFalse()
        ->and($user->can('create', [Task::class, $project]))->toBeFalse();
});

test('a member without the required permission cannot access project resources', function (): void {
    $project = Project::factory()->create();
    $team = Team::factory()->create();
    $task = Task::factory()->for($project)->create();
    $user = grantAccess(User::factory()->create(), 'member', ['projects.view']);
    projectWithTeam($project, $team, $user);

    expect($user->can('view', $project))->toBeFalse()
        ->and($user->can('view', $task))->toBeFalse()
        ->and($user->can('update', $task))->toBeFalse()
        ->and($user->can('create', [Task::class, $project]))->toBeFalse();
});

test('a user without any role cannot access project resources', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();

    expect($user->can('view', $project))->toBeFalse()
        ->and($user->can('viewAny', Project::class))->toBeFalse()
        ->and($user->can('create', [Task::class, $project]))->toBeFalse();
});
