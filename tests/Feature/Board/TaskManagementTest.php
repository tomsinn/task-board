<?php

declare(strict_types=1);

use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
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
function taskManagementRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 */
function taskManagementProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('a user with no teams or projects sees the board empty state', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');

    $this->actingAs($user)->get(route('board.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->where('currentProject', null)
            ->where('projects', [])
            ->where('epics', [])
            ->where('members', [])
            ->where('canEdit', false));
});

test('the board page exposes task details and update options', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $epic = Epic::factory()->for($project)->create();
    $column = $project->boardColumns()->orderBy('position')->first();

    Task::factory()->for($project)->create([
        'board_column_id' => $column->id,
        'position' => 1,
        'epic_id' => $epic->id,
        'assignee_id' => $user->id,
        'reporter_id' => $user->id,
        'description' => 'Detailed acceptance criteria',
        'due_date' => '2026-12-25',
    ]);

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('epics', 1)
            ->where('epics.0.id', $epic->id)
            ->has('members', 1)
            ->where('members.0.id', $user->id)
            ->where('currentProject.board_columns.0.tasks.0.description', 'Detailed acceptance criteria')
            ->where('currentProject.board_columns.0.tasks.0.due_date', '2026-12-25')
            ->where('currentProject.board_columns.0.tasks.0.epic_id', $epic->id)
            ->where('currentProject.board_columns.0.tasks.0.assignee_id', $user->id)
            ->where('currentProject.board_columns.0.tasks.0.board_column_id', $column->id)
            ->where('currentProject.board_columns.0.tasks.0.reporter.id', $user->id));
});

test('a member can update a task with all provided fields', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $epic = Epic::factory()->for($project)->create();
    $task = Task::factory()->for($project)->create([
        'board_column_id' => $columns[0]->id,
        'position' => 1,
    ]);

    $response = $this->actingAs($user)->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
        'title' => 'Refine backlog search',
        'description' => 'Add keyword filters',
        'type' => 'bug',
        'priority' => 'high',
        'board_column_id' => $columns[1]->id,
        'epic_id' => $epic->id,
        'assignee_id' => $user->id,
        'due_date' => '2026-12-31',
    ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    $task->refresh();

    expect($task->title)->toBe('Refine backlog search')
        ->and($task->description)->toBe('Add keyword filters')
        ->and($task->type->value)->toBe('bug')
        ->and($task->priority->value)->toBe('high')
        ->and($task->due_date?->toDateString())->toBe('2026-12-31')
        ->and($task->epic_id)->toBe($epic->id)
        ->and($task->assignee_id)->toBe($user->id)
        ->and($task->board_column_id)->toBe($columns[1]->id);
});
test('moving a task to another column appends it after the existing tasks', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $inProgress = $columns[1];

    $first = Task::factory()->for($project)->create(['board_column_id' => $inProgress->id, 'position' => 1]);
    $second = Task::factory()->for($project)->create(['board_column_id' => $inProgress->id, 'position' => 2]);
    $task = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);

    $this->actingAs($user)
        ->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
            'title' => $task->title,
            'type' => $task->type->value,
            'priority' => $task->priority->value,
            'board_column_id' => $inProgress->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($task->fresh()->position)->toBe(3)
        ->and($first->fresh()->position)->toBe(1)
        ->and($second->fresh()->position)->toBe(2);
});

test('tasks, epics and columns from other projects cannot be used', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create(['board_column_id' => $column->id, 'position' => 1]);

    $otherProject = taskManagementProject();
    $otherEpic = Epic::factory()->for($otherProject)->create();
    $otherColumn = $otherProject->boardColumns()->orderBy('position')->first();
    $otherTask = Task::factory()->for($otherProject)->create();

    $base = [
        'title' => 'Valid title',
        'type' => 'task',
        'priority' => 'low',
        'board_column_id' => $column->id,
    ];

    $this->actingAs($user)
        ->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), array_merge($base, ['epic_id' => $otherEpic->id]))
        ->assertSessionHasErrors(['epic_id']);

    $this->actingAs($user)
        ->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), array_merge($base, ['board_column_id' => $otherColumn->id]))
        ->assertSessionHasErrors(['board_column_id']);

    $this->actingAs($user)
        ->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $otherTask->id]), $base)
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('board.tasks.destroy', ['project' => $project->id, 'task' => $otherTask->id]))
        ->assertNotFound();
});

test('a user outside the project cannot be assigned', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create(['board_column_id' => $column->id, 'position' => 1]);

    $outsider = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
            'title' => 'Valid title',
            'type' => 'task',
            'priority' => 'low',
            'board_column_id' => $column->id,
            'assignee_id' => $outsider->id,
        ])
        ->assertSessionHasErrors(['assignee_id']);

    expect($task->fresh()->assignee_id)->toBeNull();
});

test('a non-member cannot update or delete a task', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject();
    $task = Task::factory()->for($project)->create();

    $this->actingAs($user)
        ->patch(route('board.tasks.update', ['project' => $project->id, 'task' => $task->id]), [
            'title' => 'Valid title',
            'type' => 'task',
            'priority' => 'low',
            'board_column_id' => $project->boardColumns()->orderBy('position')->first()->id,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('board.tasks.destroy', ['project' => $project->id, 'task' => $task->id]))
        ->assertForbidden();

    expect(Task::find($task->id))->not->toBeNull();
});

test('a member can delete a task', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($user)
        ->delete(route('board.tasks.destroy', ['project' => $project->id, 'task' => $task->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
});

test('a member can create a task with all provided fields', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $columns = $project->boardColumns()->orderBy('position')->get();
    $epic = Epic::factory()->for($project)->create();
    Task::factory()->for($project)->create(['board_column_id' => $columns[1]->id, 'position' => 1]);

    $this->actingAs($user)->post(route('board.tasks.store', $project), [
        'title' => 'Draft onboarding guide',
        'description' => 'Cover setup and first sprint',
        'type' => 'story',
        'priority' => 'medium',
        'board_column_id' => $columns[1]->id,
        'epic_id' => $epic->id,
        'assignee_id' => $user->id,
        'due_date' => '2026-12-31',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $task = Task::where('title', 'Draft onboarding guide')->firstOrFail();

    expect($task->key)->toBe($project->key.'-2')
        ->and($task->reporter_id)->toBe($user->id)
        ->and($task->description)->toBe('Cover setup and first sprint')
        ->and($task->type->value)->toBe('story')
        ->and($task->priority->value)->toBe('medium')
        ->and($task->due_date?->toDateString())->toBe('2026-12-31')
        ->and($task->epic_id)->toBe($epic->id)
        ->and($task->assignee_id)->toBe($user->id)
        ->and($task->board_column_id)->toBe($columns[1]->id)
        ->and($task->position)->toBe(2);
});

test('tasks, epics and assignees from other projects cannot be used when creating', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();

    $otherProject = taskManagementProject();
    $otherEpic = Epic::factory()->for($otherProject)->create();
    $otherColumn = $otherProject->boardColumns()->orderBy('position')->first();
    $outsider = User::factory()->create();

    $base = [
        'title' => 'Valid title',
        'type' => 'task',
        'priority' => 'low',
        'board_column_id' => $column->id,
    ];

    $this->actingAs($user)
        ->post(route('board.tasks.store', $project), array_merge($base, ['epic_id' => $otherEpic->id]))
        ->assertSessionHasErrors(['epic_id']);

    $this->actingAs($user)
        ->post(route('board.tasks.store', $project), array_merge($base, ['board_column_id' => $otherColumn->id]))
        ->assertSessionHasErrors(['board_column_id']);

    $this->actingAs($user)
        ->post(route('board.tasks.store', $project), array_merge($base, ['assignee_id' => $outsider->id]))
        ->assertSessionHasErrors(['assignee_id']);

    $this->assertDatabaseCount('tasks', 0);
});

test('a non-member cannot create a task', function (): void {
    taskManagementRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskManagementProject();
    $column = $project->boardColumns()->orderBy('position')->first();

    $this->actingAs($user)
        ->post(route('board.tasks.store', $project), [
            'title' => 'Valid title',
            'type' => 'task',
            'priority' => 'low',
            'board_column_id' => $column->id,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('tasks', 0);
});
