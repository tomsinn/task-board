<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given role exists.
 */
function taskActivityRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 */
function taskActivityProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('creating a task records a created activity attributed to the user', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();

    $this->actingAs($user)->post(route('board.tasks.store', $project), [
        'title' => 'Set up audit trail',
        'type' => 'task',
        'priority' => 'medium',
        'board_column_id' => $column->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $task = Task::where('title', 'Set up audit trail')->sole();

    $activity = TaskActivity::where('task_id', $task->id)->sole();

    expect($activity->action)->toBe('created')
        ->and($activity->user_id)->toBe($user->id)
        ->and($activity->changes)->toBeNull();
});

test('updating tracked task fields records a human readable updated activity', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create([
        'board_column_id' => $column->id,
        'position' => 1,
        'priority' => 'low',
        'type' => 'story',
        'assignee_id' => null,
    ]);

    $this->actingAs($user)->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
        'title' => $task->title,
        'type' => 'bug',
        'priority' => 'high',
        'board_column_id' => $column->id,
        'assignee_id' => $user->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $activity = TaskActivity::where('task_id', $task->id)->sole();

    expect($activity->action)->toBe('updated')
        ->and($activity->user_id)->toBe($user->id)
        ->and($activity->changes)->toEqual([
            [
                'field' => 'priority',
                'from' => 'Low',
                'to' => 'High',
            ],
            [
                'field' => 'type',
                'from' => 'Story',
                'to' => 'Bug',
            ],
            [
                'field' => 'assignee_id',
                'from' => null,
                'to' => $user->name,
            ],
        ]);
});

test('updating only untracked fields does not record an activity', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create([
        'board_column_id' => $column->id,
        'position' => 1,
    ]);

    $this->actingAs($user)->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
        'title' => $task->title,
        'type' => $task->type->value,
        'priority' => $task->priority->value,
        'board_column_id' => $column->id,
        'description' => 'A brand new description',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseCount('task_activities', 0);
});

test('assigning a sprint to a task records an activity with the sprint name', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $sprint = Sprint::factory()->for($project)->create();
    $task = Task::factory()->for($project)->create(['sprint_id' => null]);

    $this->actingAs($user)->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), [
        'sprint_id' => $sprint->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $activity = TaskActivity::where('task_id', $task->id)->sole();

    expect($activity->action)->toBe('updated')
        ->and($activity->changes)->toEqual([
            [
                'field' => 'sprint_id',
                'from' => null,
                'to' => $sprint->name,
            ],
        ]);
});

test('moving a task to another column records a column moved activity', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $inProgress = $columns[1];
    $task = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);

    $this->actingAs($user)->patch(route('board.tasks.reorder', ['project' => $project->id]), [
        'task_id' => $task->id,
        'board_column_id' => $inProgress->id,
        'position' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $activity = TaskActivity::where('task_id', $task->id)->sole();

    expect($activity->action)->toBe('column_moved')
        ->and($activity->user_id)->toBe($user->id)
        ->and($activity->changes)->toEqual([[
            'field' => 'board_column_id',
            'from' => $todo->name,
            'to' => $inProgress->name,
        ]]);
});

test('reordering a task within the same column does not record an activity', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create(['board_column_id' => $column->id, 'position' => 1]);

    $this->actingAs($user)->patch(route('board.tasks.reorder', ['project' => $project->id]), [
        'task_id' => $task->id,
        'board_column_id' => $column->id,
        'position' => 2,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseCount('task_activities', 0);
});

test('the board page exposes task activities with the actor', function (): void {
    taskActivityRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskActivityProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create([
        'board_column_id' => $column->id,
        'position' => 1,
        'priority' => 'low',
        'type' => 'story',
    ]);

    $this->actingAs($user)->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
        'title' => $task->title,
        'type' => $task->type->value,
        'priority' => 'high',
        'board_column_id' => $column->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $activity = TaskActivity::where('task_id', $task->id)->sole();

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('currentProject.board_columns.0.tasks.0.activities', 1)
            ->where('currentProject.board_columns.0.tasks.0.activities.0.id', $activity->id)
            ->where('currentProject.board_columns.0.tasks.0.activities.0.action', 'updated')
            ->where('currentProject.board_columns.0.tasks.0.activities.0.changes.0.field', 'priority')
            ->where('currentProject.board_columns.0.tasks.0.activities.0.changes.0.from', 'Low')
            ->where('currentProject.board_columns.0.tasks.0.activities.0.changes.0.to', 'High')
            ->where('currentProject.board_columns.0.tasks.0.activities.0.actor.id', $user->id)
            ->where('currentProject.board_columns.0.tasks.0.activities.0.actor.name', $user->name));
});
