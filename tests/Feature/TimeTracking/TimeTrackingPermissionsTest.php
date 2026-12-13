<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Task;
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
function timeTrackingPermissionsRole(string $role, array $permissions): Role
{
    $created = Role::findOrCreate($role, 'web');
    $created->syncPermissions($permissions);

    return $created;
}

/**
 * Create a team with a project and task, attaching the given members.
 *
 * @return array{0: Project, 1: Task}
 */
function timeTrackingPermissionsContext(User ...$members): array
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    $task = Task::factory()->for($project)->create();

    return [$project, $task];
}

test('a user without time-entries.view cannot access the time tracking page', function (): void {
    $user = User::factory()->create();
    $user->assignRole('viewer');

    $this->actingAs($user)->get(route('time-entries.index'))->assertForbidden();
});

test('a view-only user can browse the time tracking page but cannot mutate anything', function (): void {
    $user = User::factory()->create();
    $user->assignRole(timeTrackingPermissionsRole('time-tracker-viewer', ['time-entries.view']));
    [$project, $task] = timeTrackingPermissionsContext($user);
    $entry = TimeEntry::factory()->running()->for($user)->for($project)->create();

    $this->actingAs($user)->get(route('time-entries.index'))->assertOk();

    $this->actingAs($user)->post(route('time-entries.store'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Not Allowed',
        'started_at' => '2026-12-09 09:00:00',
        'duration_seconds' => 600,
    ])->assertForbidden();

    $this->actingAs($user)->post(route('time-entries.start'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
    ])->assertForbidden();

    $this->actingAs($user)->post(route('time-entries.stop', $entry))->assertForbidden();

    $this->actingAs($user)->patch(route('time-entries.update', $entry), [
        'project_id' => $project->getKey(),
        'started_at' => '2026-12-09 09:00:00',
        'duration_seconds' => 600,
    ])->assertForbidden();

    $this->actingAs($user)->delete(route('time-entries.destroy', $entry))->assertForbidden();

    expect($entry->refresh()->ended_at)->toBeNull()
        ->and(TimeEntry::find($entry->getKey()))->not->toBeNull();
});

test('a user who can view, create, and update time entries cannot delete them', function (): void {
    $user = User::factory()->create();
    $user->assignRole(timeTrackingPermissionsRole('time-tracker', [
        'time-entries.view',
        'time-entries.create',
        'time-entries.update',
    ]));
    [$project, $task] = timeTrackingPermissionsContext($user);

    $this->actingAs($user)->post(route('time-entries.store'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Fixed the login bug',
        'started_at' => '2026-12-09T09:00:00.000Z',
        'duration_seconds' => 3600,
        'is_billable' => false,
    ])->assertRedirect();

    $logged = TimeEntry::query()->where('user_id', $user->getKey())->sole();

    $this->actingAs($user)->post(route('time-entries.start'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Working on the board',
        'is_billable' => true,
    ])->assertRedirect();

    $running = TimeEntry::query()->running()->where('user_id', $user->getKey())->sole();

    $this->actingAs($user)->post(route('time-entries.stop', $running))->assertRedirect();

    expect($running->refresh()->ended_at)->not->toBeNull()
        ->and($running->isRunning())->toBeFalse();

    $this->actingAs($user)->patch(route('time-entries.update', $logged), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Updated description',
        'started_at' => '2026-12-09T09:00:00.000Z',
        'duration_seconds' => 7200,
        'is_billable' => true,
    ])->assertRedirect();

    expect($logged->refresh()->description)->toBe('Updated description')
        ->and($logged->duration_seconds)->toBe(7200);

    $this->actingAs($user)->delete(route('time-entries.destroy', $logged))->assertForbidden();

    expect(TimeEntry::find($logged->getKey()))->not->toBeNull();
});
