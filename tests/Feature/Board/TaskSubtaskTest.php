<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubtask;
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
function taskSubtaskRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 */
function taskSubtaskProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('a member can create subtasks with auto-incrementing positions', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create(['board_column_id' => $column->id, 'position' => 1]);

    $this->actingAs($user)->post(route('board.tasks.subtasks.store', ['project' => $project->id, 'task' => $task->id]), [
        'title' => 'Write tests',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('board.tasks.subtasks.store', ['project' => $project->id, 'task' => $task->id]), [
        'title' => 'Update docs',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $first = TaskSubtask::where('task_id', $task->id)->orderBy('position')->firstOrFail();
    $second = TaskSubtask::where('task_id', $task->id)->orderBy('position')->skip(1)->take(1)->sole();

    expect($first->title)->toBe('Write tests')
        ->and($first->position)->toBe(1)
        ->and($first->is_completed)->toBeFalse()
        ->and($second->title)->toBe('Update docs')
        ->and($second->position)->toBe(2);
});

test('an empty subtask title is rejected', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject($user);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($user)->post(route('board.tasks.subtasks.store', ['project' => $project->id, 'task' => $task->id]), [
        'title' => '',
    ])->assertSessionHasErrors(['title']);

    $this->assertDatabaseCount('task_subtasks', 0);
});

test('a member can toggle a subtask completion status', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject($user);
    $task = Task::factory()->for($project)->create();
    $subtask = TaskSubtask::factory()->for($task)->create();

    $this->actingAs($user)
        ->patch(route('board.tasks.subtasks.toggle', ['project' => $project->id, 'task' => $task->id, 'subtask' => $subtask->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($subtask->fresh()->is_completed)->toBeTrue();

    $this->actingAs($user)
        ->patch(route('board.tasks.subtasks.toggle', ['project' => $project->id, 'task' => $task->id, 'subtask' => $subtask->id]))
        ->assertRedirect();

    expect($subtask->fresh()->is_completed)->toBeFalse();
});

test('a member can delete a subtask', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject($user);
    $task = Task::factory()->for($project)->create();
    $subtask = TaskSubtask::factory()->for($task)->create();

    $this->actingAs($user)
        ->delete(route('board.tasks.subtasks.destroy', ['project' => $project->id, 'task' => $task->id, 'subtask' => $subtask->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('task_subtasks', ['id' => $subtask->id]);
});

test('the board exposes subtasks for each task', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create(['board_column_id' => $column->id, 'position' => 1]);
    $subtask = TaskSubtask::factory()->for($task)->completed()->create();

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('currentProject.board_columns.0.tasks.0.subtasks', 1)
            ->where('currentProject.board_columns.0.tasks.0.subtasks.0.id', $subtask->id)
            ->where('currentProject.board_columns.0.tasks.0.subtasks.0.title', $subtask->title)
            ->where('currentProject.board_columns.0.tasks.0.subtasks.0.is_completed', true)
            ->where('currentProject.board_columns.0.tasks.0.subtasks.0.position', $subtask->position));
});

test('a subtask belonging to a task in another project cannot be created on, toggled, or deleted', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject($user);
    $otherProject = taskSubtaskProject($user);
    $otherTask = Task::factory()->for($otherProject)->create();
    $subtask = TaskSubtask::factory()->for($otherTask)->create();

    $this->actingAs($user)
        ->post(route('board.tasks.subtasks.store', ['project' => $project->id, 'task' => $otherTask->id]), [
            'title' => 'Should not stick',
        ])
        ->assertNotFound();

    $this->actingAs($user)
        ->patch(route('board.tasks.subtasks.toggle', ['project' => $project->id, 'task' => $otherTask->id, 'subtask' => $subtask->id]))
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('board.tasks.subtasks.destroy', ['project' => $project->id, 'task' => $otherTask->id, 'subtask' => $subtask->id]))
        ->assertNotFound();

    $this->assertDatabaseHas('task_subtasks', ['id' => $subtask->id, 'is_completed' => false]);
});

test('a non-member cannot create, toggle, or delete subtasks', function (): void {
    taskSubtaskRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskSubtaskProject();
    $task = Task::factory()->for($project)->create();
    $subtask = TaskSubtask::factory()->for($task)->create();

    $this->actingAs($user)
        ->post(route('board.tasks.subtasks.store', ['project' => $project->id, 'task' => $task->id]), [
            'title' => 'Not allowed',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.tasks.subtasks.toggle', ['project' => $project->id, 'task' => $task->id, 'subtask' => $subtask->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('board.tasks.subtasks.destroy', ['project' => $project->id, 'task' => $task->id, 'subtask' => $subtask->id]))
        ->assertForbidden();

    $this->assertDatabaseCount('task_subtasks', 1);
});
