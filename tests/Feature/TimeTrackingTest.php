<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given role exists.
 */
function timeTrackingRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 */
function timeTrackingMemberProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('starting a timer stops the previously running timer', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);
    $task = Task::factory()->for($project)->create();

    $running = TimeEntry::factory()->running()->for($user)->for($project)->create([
        'started_at' => now()->subMinutes(30),
    ]);

    $this->actingAs($user)->post(route('time-entries.start'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Working on the board',
        'is_billable' => true,
    ])->assertRedirect();

    $running->refresh();

    expect($running->ended_at)->not->toBeNull()
        ->and($running->isRunning())->toBeFalse()
        ->and($running->duration_seconds)->toBeGreaterThanOrEqual(1);

    $newEntry = TimeEntry::query()->running()->where('user_id', $user->getKey())->first();

    expect($newEntry)->not->toBeNull()
        ->and($newEntry->project_id)->toBe($project->getKey())
        ->and($newEntry->task_id)->toBe($task->getKey())
        ->and($newEntry->description)->toBe('Working on the board')
        ->and($newEntry->is_billable)->toBeTrue();
});

test('a user can stop their running timer', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);

    $entry = TimeEntry::factory()->running()->for($user)->for($project)->create();

    $this->actingAs($user)->post(route('time-entries.stop', $entry))->assertRedirect();

    $entry->refresh();

    expect($entry->ended_at)->not->toBeNull()
        ->and($entry->isRunning())->toBeFalse()
        ->and($entry->duration_seconds)->toBeGreaterThanOrEqual(1);
});

test('a user can log time manually', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($user)->post(route('time-entries.store'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Fixed the login bug',
        'started_at' => '2026-12-07T09:00:00.000Z',
        'duration_seconds' => 3600,
        'is_billable' => false,
    ])->assertRedirect();

    $entry = TimeEntry::query()->where('user_id', $user->getKey())->firstOrFail();

    expect($entry->started_at?->toIso8601String())->toBe('2026-12-07T09:00:00+00:00')
        ->and($entry->ended_at?->toIso8601String())->toBe('2026-12-07T10:00:00+00:00')
        ->and($entry->duration_seconds)->toBe(3600)
        ->and($entry->is_billable)->toBeFalse()
        ->and($entry->task_id)->toBe($task->getKey());
});

test('a user can update and delete their own time entry', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);
    $task = Task::factory()->for($project)->create();

    $entry = TimeEntry::factory()->for($user)->for($project)->create([
        'started_at' => '2026-12-08 10:00:00',
        'duration_seconds' => 600,
    ]);

    $this->actingAs($user)->patch(route('time-entries.update', $entry), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Updated description',
        'started_at' => '2026-12-08T10:00:00.000Z',
        'duration_seconds' => 7200,
        'is_billable' => true,
    ])->assertRedirect();

    $entry->refresh();

    expect($entry->description)->toBe('Updated description')
        ->and($entry->task_id)->toBe($task->getKey())
        ->and($entry->duration_seconds)->toBe(7200)
        ->and($entry->started_at?->toIso8601String())->toBe('2026-12-08T10:00:00+00:00')
        ->and($entry->ended_at?->toIso8601String())->toBe('2026-12-08T12:00:00+00:00');

    $this->actingAs($user)->delete(route('time-entries.destroy', $entry))->assertRedirect();

    expect(TimeEntry::find($entry->getKey()))->toBeNull();
});

test('a user cannot modify time entries tracked by other users', function (): void {
    timeTrackingRole('member');
    $owner = User::factory()->create();
    $owner->assignRole('member');
    $intruder = User::factory()->create();
    $intruder->assignRole('member');
    $project = timeTrackingMemberProject($owner);
    $entry = TimeEntry::factory()->running()->for($owner)->for($project)->create();

    $this->actingAs($intruder)->post(route('time-entries.stop', $entry))->assertForbidden();

    $this->actingAs($intruder)->patch(route('time-entries.update', $entry), [
        'project_id' => $project->getKey(),
        'started_at' => '2026-12-09 09:00:00',
        'duration_seconds' => 600,
    ])->assertForbidden();

    $this->actingAs($intruder)->delete(route('time-entries.destroy', $entry))->assertForbidden();
});

test('a user cannot track time on a project they cannot see', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $hiddenProject = timeTrackingMemberProject();

    $this->actingAs($user)
        ->post(route('time-entries.start'), ['project_id' => $hiddenProject->getKey()])
        ->assertForbidden();

    $this->actingAs($user)->post(route('time-entries.store'), [
        'project_id' => $hiddenProject->getKey(),
        'started_at' => '2026-12-09 09:00:00',
        'duration_seconds' => 600,
    ])->assertForbidden();
});

test('the time tracking index filters entries by week, project and billability', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);

    $thisWeekStart = now()->startOfWeek()->setTime(9, 0, 0);
    $lastWeekStart = $thisWeekStart->copy()->subWeek();

    TimeEntry::factory()->for($user)->for($project)->create([
        'started_at' => $thisWeekStart,
        'duration_seconds' => 3600,
        'is_billable' => true,
    ]);
    TimeEntry::factory()->for($user)->for($project)->nonBillable()->create([
        'started_at' => $thisWeekStart,
        'duration_seconds' => 1800,
    ]);
    TimeEntry::factory()->for($user)->for($project)->create([
        'started_at' => $lastWeekStart,
        'duration_seconds' => 900,
    ]);

    $this->actingAs($user)->get(route('time-entries.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('time-entries/index', false)
            ->has('entries', 2)
            ->where('summary.total_seconds', 5400)
            ->where('summary.billable_seconds', 3600)
            ->has('summary.daily_breakdown', 7));

    $this->actingAs($user)->get(route('time-entries.index', ['billable' => '0']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries', 1)
            ->where('summary.total_seconds', 1800));

    $this->actingAs($user)->get(route('time-entries.index', ['week_start' => $lastWeekStart->toDateString()]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries', 1)
            ->where('summary.total_seconds', 900));
});

test('board props summarize logged time on tasks', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);
    $task = Task::factory()->for($project)->create();

    TimeEntry::factory()->for($user)->for($project)->for($task)->create([
        'started_at' => '2026-12-08 09:00:00',
        'duration_seconds' => 3600,
    ]);
    TimeEntry::factory()->for($user)->for($project)->for($task)->create([
        'started_at' => '2026-12-08 11:00:00',
        'duration_seconds' => 1800,
    ]);
    TimeEntry::factory()->running()->for($user)->for($project)->for($task)->create([
        'started_at' => now()->subMinutes(10),
    ]);

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('currentProject.board_columns.0.tasks.0.time_entries', 3)
            ->where('currentProject.board_columns.0.tasks.0.project_id', $project->getKey())
            ->where('currentProject.board_columns.0.tasks.0.logged_seconds', 5400)
            ->where('currentProject.board_columns.0.tasks.0.time_entries.0.is_running', true));
});

test('logging time manually from the board updates the task summary without touching its audit trail', function (): void {
    timeTrackingRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $project = timeTrackingMemberProject($user);
    $task = Task::factory()->for($project)->create();
    $activitiesBefore = $task->activities()->count();

    $this->actingAs($user)->post(route('time-entries.store'), [
        'project_id' => $project->getKey(),
        'task_id' => $task->getKey(),
        'description' => 'Board follow-up',
        'started_at' => '2026-12-08T14:00:00.000Z',
        'duration_seconds' => 900,
        'is_billable' => true,
    ])->assertRedirect();

    expect($task->activities()->count())->toBe($activitiesBefore);

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('currentProject.board_columns.0.tasks.0.time_entries', 1)
            ->where('currentProject.board_columns.0.tasks.0.logged_seconds', 900)
            ->where('currentProject.board_columns.0.tasks.0.time_entries.0.task.id', $task->getKey()));
});
