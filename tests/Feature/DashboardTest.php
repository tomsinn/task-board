<?php

declare(strict_types=1);

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function dashboardRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

function dashboardProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('guests are redirected to the login page', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('dashboard returns empty state for users without memberships', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $project = dashboardProject($otherUser);

    Task::factory()->for($project)->create([
        'assignee_id' => $otherUser->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats.myOpenCount', 0)
            ->where('stats.highPriorityCount', 0)
            ->where('stats.overdueCount', 0)
            ->where('stats.dueSoonCount', 0)
            ->where('stats.completedCount', 0)
            ->where('stats.totalCount', 0)
            ->has('myTasks', 0)
            ->has('projects', 0));
});

test('standard member only sees projects attached to their teams', function (): void {
    dashboardRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    $otherUser = User::factory()->create();

    $visibleProject = dashboardProject($user);
    $hiddenProject = dashboardProject($otherUser);

    $visibleTask = Task::factory()->for($visibleProject)->create([
        'assignee_id' => $user->id,
        'priority' => TaskPriority::Low,
        'type' => TaskType::Task,
    ]);

    Task::factory()->for($hiddenProject)->create([
        'assignee_id' => $user->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('projects', 1)
            ->where('projects.0.id', $visibleProject->id)
            ->has('myTasks', 1)
            ->where('myTasks.0.id', $visibleTask->id)
            ->where('stats.myOpenCount', 1)
            ->where('stats.highPriorityCount', 0)
            ->where('stats.totalCount', 1));
});

test('privileged roles see all projects', function (string $role): void {
    dashboardRole($role);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    foreach ([dashboardProject(), dashboardProject()] as $project) {
        Task::factory()->for($project)->create([
            'assignee_id' => $admin->id,
            'priority' => TaskPriority::Medium,
            'type' => TaskType::Task,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('projects', 2)
            ->has('myTasks', 2)
            ->where('stats.myOpenCount', 2)
            ->where('stats.totalCount', 2));
})->with(['admin', 'super-admin']);

test('dashboard kpi stats are accurate', function (): void {
    $this->travelTo(now()->startOfDay()->addHours(12));

    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $project = dashboardProject($user);
    $hiddenProject = dashboardProject($otherUser);

    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $inProgress = $columns[1];
    $done = $columns[3];

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDay()->toDateString(),
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $inProgress->id,
        'priority' => TaskPriority::Medium,
        'type' => TaskType::Task,
        'due_date' => now()->toDateString(),
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::Medium,
        'type' => TaskType::Task,
        'due_date' => now()->addDays(7)->toDateString(),
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::Medium,
        'type' => TaskType::Task,
        'due_date' => now()->addDays(8)->toDateString(),
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::Low,
        'type' => TaskType::Task,
        'due_date' => null,
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $done->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subWeeks(2)->toDateString(),
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $otherUser->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDay()->toDateString(),
    ]);

    Task::factory()->for($hiddenProject)->create([
        'assignee_id' => $user->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats.myOpenCount', 5)
            ->where('stats.highPriorityCount', 1)
            ->where('stats.overdueCount', 1)
            ->where('stats.dueSoonCount', 2)
            ->where('stats.completedCount', 1)
            ->where('stats.totalCount', 7));
});

test('my tasks are ordered, limited to eight, and filtered', function (): void {
    $this->travelTo(now()->startOfDay()->addHours(12));

    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $project = dashboardProject($user);

    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $done = $columns[3];

    $createOpenTask = fn (?string $dueDate): Task => Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::Medium,
        'type' => TaskType::Task,
        'due_date' => $dueDate,
    ]);

    $overdue = $createOpenTask(now()->subDay()->toDateString());
    $dueToday = $createOpenTask(now()->toDateString());
    $inOneDay = $createOpenTask(now()->addDay()->toDateString());
    $inSevenDays = $createOpenTask(now()->addDays(7)->toDateString());
    $laterA = $createOpenTask(now()->addDays(30)->toDateString());
    $laterB = $createOpenTask(now()->addDays(30)->toDateString());
    $laterC = $createOpenTask(now()->addDays(30)->toDateString());
    $withoutDueDateA = $createOpenTask(null);
    $createOpenTask(null);

    Task::factory()->for($project)->create([
        'assignee_id' => $user->id,
        'board_column_id' => $done->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDays(3)->toDateString(),
    ]);

    Task::factory()->for($project)->create([
        'assignee_id' => $otherUser->id,
        'board_column_id' => $todo->id,
        'priority' => TaskPriority::High,
        'type' => TaskType::Task,
        'due_date' => now()->subDays(2)->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('myTasks', 8)
            ->where('myTasks.0.id', $overdue->id)
            ->where('myTasks.1.id', $dueToday->id)
            ->where('myTasks.2.id', $inOneDay->id)
            ->where('myTasks.3.id', $inSevenDays->id)
            ->where('myTasks.4.id', $laterA->id)
            ->where('myTasks.5.id', $laterB->id)
            ->where('myTasks.6.id', $laterC->id)
            ->where('myTasks.7.id', $withoutDueDateA->id)
            ->where('myTasks.0.is_overdue', true)
            ->where('myTasks.1.is_overdue', false)
            ->where('myTasks.7.is_overdue', false)
            ->where('myTasks.0.due_date', now()->subDay()->format('Y-m-d'))
            ->where('myTasks.7.due_date', null));
});

test('project boards include task counts per column', function (): void {
    $user = User::factory()->create();
    $project = dashboardProject($user);

    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $inProgress = $columns[1];
    $done = $columns[3];

    foreach ([$todo->id, $todo->id, $inProgress->id, $done->id] as $columnId) {
        Task::factory()->for($project)->create([
            'assignee_id' => $user->id,
            'board_column_id' => $columnId,
            'priority' => TaskPriority::Medium,
            'type' => TaskType::Task,
            'due_date' => null,
        ]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.total_tasks', 4)
            ->where('projects.0.completed_tasks', 1)
            ->has('projects.0.columns', 4)
            ->where('projects.0.columns.0.name', 'To Do')
            ->where('projects.0.columns.0.tasks_count', 2)
            ->where('projects.0.columns.1.tasks_count', 1)
            ->where('projects.0.columns.2.tasks_count', 0)
            ->where('projects.0.columns.3.name', 'Done')
            ->where('projects.0.columns.3.tasks_count', 1));
});
