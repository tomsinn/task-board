<?php

declare(strict_types=1);

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('a team belongs to many users', function (): void {
    $team = Team::factory()->create();
    $users = User::factory()->count(3)->create();

    $team->users()->attach($users->modelKeys());

    expect($team->users)->toHaveCount(3)
        ->and($team->users->pluck('id'))->toContain(...$users->modelKeys())
        ->and($team->users->first()?->pivot->created_at)->not->toBeNull();
});

test('a user belongs to many teams', function (): void {
    $user = User::factory()->create();
    $teams = Team::factory()->count(3)->create();

    $user->teams()->attach($teams->modelKeys());

    expect($user->teams)->toHaveCount(3)
        ->and($user->teams->pluck('id'))->toContain(...$teams->modelKeys())
        ->and($user->teams->first()?->pivot->created_at)->not->toBeNull();
});

test('a project belongs to many teams', function (): void {
    $project = Project::factory()->create();
    $teams = Team::factory()->count(3)->create();

    $project->teams()->attach($teams->modelKeys());

    expect($project->teams)->toHaveCount(3)
        ->and($project->teams->pluck('id'))->toContain(...$teams->modelKeys())
        ->and($project->teams->first()?->pivot->created_at)->not->toBeNull();
});

test('a team belongs to many projects', function (): void {
    $team = Team::factory()->create();
    $projects = Project::factory()->count(3)->create();

    $team->projects()->attach($projects->modelKeys());

    expect($team->projects)->toHaveCount(3)
        ->and($team->projects->pluck('id'))->toContain(...$projects->modelKeys())
        ->and($team->projects->first()?->pivot->created_at)->not->toBeNull();
});

test('a team has many tasks', function (): void {
    $team = Team::factory()->create();
    $tasks = Task::factory()->count(3)->create(['team_id' => $team->id]);

    expect($team->tasks)->toHaveCount(3)
        ->and($team->tasks->pluck('id')->sort()->values()->all())->toBe($tasks->pluck('id')->sort()->values()->all());
});

test('a project has many epics', function (): void {
    $project = Project::factory()->create();
    $epics = Epic::factory()->count(3)->for($project)->create();

    expect($project->epics)->toHaveCount(3)
        ->and($project->epics->modelKeys())->toBe($epics->modelKeys());
});

test('an epic belongs to a project', function (): void {
    $epic = Epic::factory()->create();

    expect($epic->project->id)->toBe($epic->project_id);
});

test('a project has many tasks', function (): void {
    $project = Project::factory()->create();
    $tasks = Task::factory()->count(3)->for($project)->create();

    expect($project->tasks)->toHaveCount(3)
        ->and($project->tasks->pluck('id')->sort()->values()->all())->toBe($tasks->pluck('id')->sort()->values()->all());
});

test('a task belongs to a project', function (): void {
    $task = Task::factory()->create();

    expect($task->project->id)->toBe($task->project_id);
});

test('an epic has many tasks', function (): void {
    $epic = Epic::factory()->create();
    $tasks = Task::factory()->count(3)->for($epic->project)->for($epic)->create();

    expect($epic->tasks)->toHaveCount(3)
        ->and($epic->tasks->pluck('id')->sort()->values()->all())->toBe($tasks->pluck('id')->sort()->values()->all());
});

test('a task belongs to an epic', function (): void {
    $project = Project::factory()->create();
    $task = Task::factory()->for($project)->create();

    expect($task->epic)->toBeNull();

    $epic = Epic::factory()->for($project)->create();
    $task->update(['epic_id' => $epic->id]);

    expect($task->fresh()->epic->id)->toBe($epic->id);
});

test('a task belongs to a team', function (): void {
    $task = Task::factory()->create();

    expect($task->team)->toBeNull();

    $team = Team::factory()->create();
    $task->update(['team_id' => $team->id]);

    expect($task->fresh()->team->id)->toBe($team->id);
});

test('a task belongs to an assignee', function (): void {
    $task = Task::factory()->create();

    expect($task->assignee)->toBeNull();

    $user = User::factory()->create();
    $task->update(['assignee_id' => $user->id]);

    expect($task->fresh()->assignee->id)->toBe($user->id);
});

test('a user has many assigned tasks', function (): void {
    $user = User::factory()->create();
    $tasks = Task::factory()->count(3)->create(['assignee_id' => $user->id]);

    expect($user->assignedTasks)->toHaveCount(3)
        ->and($user->assignedTasks->pluck('id')->sort()->values()->all())->toBe($tasks->pluck('id')->sort()->values()->all());
});

test('a task casts status and priority to enums', function (): void {
    $task = Task::factory()->create([
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::High,
    ]);

    expect($task->fresh()->status)->toBe(TaskStatus::InProgress)
        ->and($task->fresh()->priority)->toBe(TaskPriority::High);
});
