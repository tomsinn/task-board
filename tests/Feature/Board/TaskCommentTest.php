<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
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
function taskCommentRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 */
function taskCommentProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('a member can comment on a task and the board exposes the comments', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject($user);
    $column = $project->boardColumns()->orderBy('position')->first();
    $task = Task::factory()->for($project)->create(['board_column_id' => $column->id, 'position' => 1]);

    $this->actingAs($user)->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $task->id]), [
        'body' => 'Looks good to me',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $comment = TaskComment::where('task_id', $task->id)->sole();

    expect($comment->body)->toBe('Looks good to me')
        ->and($comment->user_id)->toBe($user->id);

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('currentProject.board_columns.0.tasks.0.comments', 1)
            ->where('currentProject.board_columns.0.tasks.0.comments.0.id', $comment->id)
            ->where('currentProject.board_columns.0.tasks.0.comments.0.body', 'Looks good to me')
            ->where('currentProject.board_columns.0.tasks.0.comments.0.author.id', $user->id)
            ->where('currentProject.board_columns.0.tasks.0.comments.0.author.name', $user->name));
});

test('an empty comment body is rejected', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject($user);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($user)->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $task->id]), [
        'body' => '',
    ])->assertSessionHasErrors(['body']);

    $this->assertDatabaseCount('task_comments', 0);
});

test('a task from another project cannot receive a comment', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject($user);
    $otherProject = taskCommentProject($user);
    $otherTask = Task::factory()->for($otherProject)->create();

    $this->actingAs($user)
        ->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $otherTask->id]), [
            'body' => 'Should not stick',
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('task_comments', 0);
});

test('a member can delete their own comment', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject($user);
    $task = Task::factory()->for($project)->create();
    $comment = TaskComment::factory()->for($task)->for($user, 'author')->create();

    $this->actingAs($user)
        ->delete(route('board.tasks.comments.destroy', ['project' => $project->id, 'task' => $task->id, 'comment' => $comment->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('task_comments', ['id' => $comment->id]);
});

test('a member cannot delete a comment authored by someone else', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject($user);
    $task = Task::factory()->for($project)->create();
    $comment = TaskComment::factory()->create([
        'task_id' => $task->id,
        'user_id' => User::factory()->create()->id,
    ]);

    $this->actingAs($user)
        ->delete(route('board.tasks.comments.destroy', ['project' => $project->id, 'task' => $task->id, 'comment' => $comment->id]))
        ->assertForbidden();

    $this->assertDatabaseHas('task_comments', ['id' => $comment->id]);
});

test('an admin can delete a comment authored by someone else', function (): void {
    taskCommentRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $project = taskCommentProject($admin);
    $task = Task::factory()->for($project)->create();
    $comment = TaskComment::factory()->create([
        'task_id' => $task->id,
        'user_id' => User::factory()->create()->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('board.tasks.comments.destroy', ['project' => $project->id, 'task' => $task->id, 'comment' => $comment->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('task_comments', ['id' => $comment->id]);
});

test('a comment belonging to a task in another project cannot be deleted', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject($user);
    $otherProject = taskCommentProject($user);
    $otherTask = Task::factory()->for($otherProject)->create();
    $comment = TaskComment::factory()->create([
        'task_id' => $otherTask->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->delete(route('board.tasks.comments.destroy', ['project' => $project->id, 'task' => $otherTask->id, 'comment' => $comment->id]))
        ->assertNotFound();

    $this->assertDatabaseHas('task_comments', ['id' => $comment->id]);
});

test('a non-member cannot comment on or delete comments from a task', function (): void {
    taskCommentRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = taskCommentProject();
    $task = Task::factory()->for($project)->create();
    $comment = TaskComment::factory()->for($task)->for($user, 'author')->create();

    $this->actingAs($user)
        ->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $task->id]), [
            'body' => 'Not allowed',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('board.tasks.comments.destroy', ['project' => $project->id, 'task' => $task->id, 'comment' => $comment->id]))
        ->assertForbidden();

    $this->assertDatabaseCount('task_comments', 1);
});
