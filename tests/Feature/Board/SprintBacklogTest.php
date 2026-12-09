<?php

declare(strict_types=1);

use App\Enums\SprintStatus;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Sprint;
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
function sprintBacklogRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 */
function sprintBacklogProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

/**
 * Get the first unfinished and the completed board column of a project.
 *
 * @return array{0: BoardColumn, 1: BoardColumn}
 */
function sprintBacklogColumns(Project $project): array
{
    $columns = $project->boardColumns()->orderBy('position')->get();

    return [$columns->where('is_completed', false)->firstOrFail(), $columns->last()];
}

test('a member can view the backlog for a project', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    [$todo, $done] = sprintBacklogColumns($project);

    $sprint = Sprint::factory()->for($project)->create();
    $backlogTask = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);
    $sprintTask = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 2, 'sprint_id' => $sprint->id]);
    Task::factory()->for($project)->create(['board_column_id' => $done->id, 'position' => 1]);

    $this->actingAs($user)->get(route('board.backlog', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/backlog', false)
            ->where('currentProject.id', $project->id)
            ->where('activeSprint', null)
            ->has('planningSprints', 1)
            ->where('planningSprints.0.id', $sprint->id)
            ->where('planningSprints.0.status', 'planning')
            ->has('planningSprints.0.tasks', 1)
            ->where('planningSprints.0.tasks.0.id', $sprintTask->id)
            ->has('backlogTasks', 1)
            ->where('backlogTasks.0.id', $backlogTask->id)
            ->where('backlogTasks.0.sprint_id', null)
            ->has('columns', 4)
            ->where('canEdit', true));
});

test('a member can create a sprint', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);

    $this->actingAs($user)->post(route('board.sprints.store', $project), [
        'name' => 'Sprint 1',
        'goal' => 'Ship the backlog MVP',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('sprints', [
        'project_id' => $project->id,
        'name' => 'Sprint 1',
        'goal' => 'Ship the backlog MVP',
        'status' => 'planning',
    ]);
});

test('a member can start a planning sprint and the board exposes it', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    [$todo] = sprintBacklogColumns($project);
    $sprint = Sprint::factory()->for($project)->create();
    $sprintTask = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'sprint_id' => $sprint->id]);

    $this->actingAs($user)->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $sprint->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $sprint->refresh();

    expect($sprint->status)->toBe(SprintStatus::Active)
        ->and($sprint->starts_at?->toDateString())->toBe(now()->toDateString());

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->where('currentProject.active_sprint.id', $sprint->id)
            ->where('currentProject.active_sprint.status', 'active'));

    $this->actingAs($user)->get(route('board.backlog', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/backlog', false)
            ->where('activeSprint.id', $sprint->id)
            ->where('activeSprint.status', 'active')
            ->has('activeSprint.tasks', 1)
            ->where('activeSprint.tasks.0.id', $sprintTask->id));
});

test('a project cannot have two simultaneous active sprints', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    $first = Sprint::factory()->for($project)->create();
    $second = Sprint::factory()->for($project)->create();

    $this->actingAs($user)->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $first->id]))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $second->id]))
        ->assertRedirect()
        ->assertSessionHasErrors('sprint');

    expect($second->fresh()->status)->toBe(SprintStatus::Planning);
});

test('a member can assign a backlog task to a sprint and move it back to the backlog', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    [$todo] = sprintBacklogColumns($project);
    $task = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);
    $sprint = Sprint::factory()->for($project)->create();

    $this->actingAs($user)->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), [
        'sprint_id' => $sprint->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($task->fresh()->sprint_id)->toBe($sprint->id);

    $this->actingAs($user)->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), [
        'sprint_id' => null,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($task->fresh()->sprint_id)->toBeNull();
});

test('sprints and tasks from other projects cannot be used', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    [$todo] = sprintBacklogColumns($project);
    $task = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);

    $otherProject = sprintBacklogProject();
    $otherSprint = Sprint::factory()->for($otherProject)->create();
    $otherTask = Task::factory()->for($otherProject)->create();
    $projectSprint = Sprint::factory()->for($project)->create();

    $this->actingAs($user)
        ->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), ['sprint_id' => $otherSprint->id])
        ->assertSessionHasErrors(['sprint_id']);

    $this->actingAs($user)
        ->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $otherTask->id]), ['sprint_id' => $projectSprint->id])
        ->assertNotFound();

    $this->actingAs($user)
        ->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $otherSprint->id]))
        ->assertNotFound();

    expect($task->fresh()->sprint_id)->toBeNull();
});

test('completing a sprint rolls unfinished tasks into the next planning sprint', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    [$todo, $done] = sprintBacklogColumns($project);

    $sprint = Sprint::factory()->for($project)->active()->create();
    $target = Sprint::factory()->for($project)->create();
    $unfinished = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1, 'sprint_id' => $sprint->id]);
    $finished = Task::factory()->for($project)->create(['board_column_id' => $done->id, 'position' => 1, 'sprint_id' => $sprint->id]);

    $this->actingAs($user)->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $sprint->id]), [
        'target_sprint_id' => $target->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($sprint->fresh()->status)->toBe(SprintStatus::Completed)
        ->and($unfinished->fresh()->sprint_id)->toBe($target->id)
        ->and($finished->fresh()->sprint_id)->toBe($sprint->id);
});

test('completing a sprint without a target rolls unfinished tasks into the backlog', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);
    [$todo, $done] = sprintBacklogColumns($project);

    $sprint = Sprint::factory()->for($project)->active()->create();
    $unfinished = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1, 'sprint_id' => $sprint->id]);
    $finished = Task::factory()->for($project)->create(['board_column_id' => $done->id, 'position' => 1, 'sprint_id' => $sprint->id]);

    $this->actingAs($user)->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $sprint->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($sprint->fresh()->status)->toBe(SprintStatus::Completed)
        ->and($unfinished->fresh()->sprint_id)->toBeNull()
        ->and($finished->fresh()->sprint_id)->toBe($sprint->id);
});

test('the rollover target sprint must belong to the project and be in planning', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject($user);

    $sprint = Sprint::factory()->for($project)->active()->create();
    $otherProject = sprintBacklogProject();
    $otherSprint = Sprint::factory()->for($otherProject)->create();
    $completedSprint = Sprint::factory()->for($project)->completed()->create();

    $this->actingAs($user)
        ->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $sprint->id]), ['target_sprint_id' => $otherSprint->id])
        ->assertSessionHasErrors(['target_sprint_id']);

    $this->actingAs($user)
        ->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $sprint->id]), ['target_sprint_id' => $completedSprint->id])
        ->assertSessionHasErrors(['target_sprint_id']);

    expect($sprint->fresh()->status)->toBe(SprintStatus::Active);
});

test('a non-member cannot view or modify the backlog', function (): void {
    sprintBacklogRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = sprintBacklogProject();
    [$todo] = sprintBacklogColumns($project);
    $task = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);
    $sprint = Sprint::factory()->for($project)->create();

    $this->actingAs($user)->get(route('board.backlog', $project))->assertForbidden();

    $this->actingAs($user)->post(route('board.sprints.store', $project), ['name' => 'Sprint 1'])->assertForbidden();

    $this->actingAs($user)->patch(route('board.sprints.start', ['project' => $project->id, 'sprint' => $sprint->id]))->assertForbidden();

    $this->actingAs($user)->patch(route('board.sprints.complete', ['project' => $project->id, 'sprint' => $sprint->id]))->assertForbidden();

    $this->actingAs($user)->patch(route('board.tasks.sprint.update', ['project' => $project->id, 'task' => $task->id]), ['sprint_id' => $sprint->id])->assertForbidden();

    expect($sprint->fresh()->status)->toBe(SprintStatus::Planning)
        ->and($task->fresh()->sprint_id)->toBeNull()
        ->and(Sprint::where('name', 'Sprint 1')->exists())->toBeFalse();
});
