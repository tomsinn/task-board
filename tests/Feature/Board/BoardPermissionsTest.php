<?php

declare(strict_types=1);

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubtask;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

/**
 * Create a project attached to a team the given users belong to.
 */
function boardPermissionsProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('a viewer can browse the board but cannot create, update, delete or reorder anything', function (): void {
    $user = User::factory()->create();
    $user->assignRole('viewer');
    $project = boardPermissionsProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $task = Task::factory()->for($project)->create(['board_column_id' => $columns[0]->id, 'position' => 1]);

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->where('can.createTask', false)
            ->where('can.updateTask', false)
            ->where('can.deleteTask', false)
            ->where('can.manageBoard', false));

    $this->actingAs($user)->post(route('board.tasks.store', $project), [
        'title' => 'Not allowed',
        'type' => 'task',
        'priority' => 'low',
        'board_column_id' => $columns[0]->id,
    ])->assertForbidden();

    $this->actingAs($user)->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
        'title' => 'Not allowed',
        'type' => 'task',
        'priority' => 'low',
        'board_column_id' => $columns[0]->id,
    ])->assertForbidden();

    $this->actingAs($user)->patch(route('board.tasks.reorder', $project), [
        'task_id' => $task->id,
        'board_column_id' => $columns[1]->id,
        'position' => 1,
    ])->assertForbidden();

    $this->actingAs($user)
        ->delete(route('board.tasks.destroy', ['project' => $project->id, 'task' => $task->id]))
        ->assertForbidden();

    $this->actingAs($user)->patch(route('board.columns.reorder', $project), [
        'column_ids' => $columns->pluck('id')->values()->all(),
    ])->assertForbidden();

    $this->actingAs($user)
        ->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $task->id]), [
            'body' => 'Not allowed',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('board.tasks.subtasks.store', ['project' => $project->id, 'task' => $task->id]), [
            'title' => 'Not allowed',
        ])
        ->assertForbidden();

    expect(Task::find($task->id))->not->toBeNull()
        ->and(Task::where('title', 'Not allowed')->exists())->toBeFalse()
        ->and($task->fresh()->board_column_id)->toBe($columns[0]->id)
        ->and(TaskComment::count())->toBe(0)
        ->and(TaskSubtask::count())->toBe(0);
});
test('a contributor can create and reorder tasks but cannot delete tasks or reorder columns', function (): void {
    $role = Role::findOrCreate('contributor', 'web');
    $role->syncPermissions(['tasks.view', 'tasks.create', 'tasks.update']);

    $user = User::factory()->create();
    $user->assignRole($role);
    $project = boardPermissionsProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $inProgress = $columns[1];
    $task = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);

    $this->actingAs($user)->post(route('board.tasks.store', $project), [
        'title' => 'Created by contributor',
        'type' => 'task',
        'priority' => 'low',
        'board_column_id' => $todo->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($user)->patch(route('board.tasks.reorder', $project), [
        'task_id' => $task->id,
        'board_column_id' => $inProgress->id,
        'position' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->delete(route('board.tasks.destroy', ['project' => $project->id, 'task' => $task->id]))
        ->assertForbidden();

    $this->actingAs($user)->patch(route('board.columns.reorder', $project), [
        'column_ids' => $columns->pluck('id')->values()->all(),
    ])->assertForbidden();

    expect(Task::where('title', 'Created by contributor')->exists())->toBeTrue()
        ->and($task->fresh()->board_column_id)->toBe($inProgress->id)
        ->and(Task::find($task->id))->not->toBeNull();
});

test('a member without sprint management permission cannot manage sprints or assign tasks to them', function (): void {
    $user = User::factory()->create();
    $user->assignRole('viewer');
    $project = boardPermissionsProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $task = Task::factory()->for($project)->create(['board_column_id' => $columns[0]->id, 'position' => 1]);
    $sprint = Sprint::factory()->for($project)->create();
    $activeSprint = Sprint::factory()->for($project)->active()->create();

    $this->actingAs($user)->post(route('board.sprints.store', $project), ['name' => 'Sprint 99'])->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $sprint->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $activeSprint->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), [
            'sprint_id' => $sprint->id,
        ])
        ->assertForbidden();

    expect(Sprint::where('name', 'Sprint 99')->exists())->toBeFalse()
        ->and($sprint->fresh()->status)->toBe(SprintStatus::Planning)
        ->and($activeSprint->fresh()->status)->toBe(SprintStatus::Active)
        ->and($task->fresh()->sprint_id)->toBeNull();
});

test('a member who can create sprints but not manage them sees the create capability only and cannot start, complete, or assign sprints', function (): void {
    $role = Role::findOrCreate('sprint-creator', 'web');
    $role->syncPermissions(['projects.view', 'tasks.view', 'sprints.create']);

    $user = User::factory()->create();
    $user->assignRole($role);
    $project = boardPermissionsProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $task = Task::factory()->for($project)->create(['board_column_id' => $columns[0]->id, 'position' => 1]);
    $sprint = Sprint::factory()->for($project)->create();
    $activeSprint = Sprint::factory()->for($project)->active()->create();

    $this->actingAs($user)->get(route('board.backlog', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/backlog', false)
            ->where('can.createSprint', true)
            ->where('can.manageSprints', false)
            ->where('canEdit', true));

    $this->actingAs($user)->post(route('board.sprints.store', $project), ['name' => 'Sprint 99'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $sprint->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $activeSprint->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), [
            'sprint_id' => $sprint->id,
        ])
        ->assertForbidden();

    expect(Sprint::where('name', 'Sprint 99')->exists())->toBeTrue()
        ->and($sprint->fresh()->status)->toBe(SprintStatus::Planning)
        ->and($activeSprint->fresh()->status)->toBe(SprintStatus::Active)
        ->and($task->fresh()->sprint_id)->toBeNull();
});

test('a member who can manage sprints but not create them cannot create sprints but can start, complete, and assign them', function (): void {
    $role = Role::findOrCreate('sprint-manager', 'web');
    $role->syncPermissions(['projects.view', 'tasks.view', 'sprints.manage']);

    $user = User::factory()->create();
    $user->assignRole($role);
    $project = boardPermissionsProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $task = Task::factory()->for($project)->create(['board_column_id' => $columns[0]->id, 'position' => 1]);
    $sprint = Sprint::factory()->for($project)->create();
    $targetSprint = Sprint::factory()->for($project)->create();

    $this->actingAs($user)->get(route('board.backlog', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/backlog', false)
            ->where('can.createSprint', false)
            ->where('can.manageSprints', true)
            ->where('canEdit', true));

    $this->actingAs($user)->post(route('board.sprints.store', $project), ['name' => 'Sprint 99'])->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $sprint->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $sprint->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), [
            'sprint_id' => $targetSprint->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Sprint::where('name', 'Sprint 99')->exists())->toBeFalse()
        ->and($sprint->fresh()->status)->toBe(SprintStatus::Completed)
        ->and($task->fresh()->sprint_id)->toBe($targetSprint->id);
});
