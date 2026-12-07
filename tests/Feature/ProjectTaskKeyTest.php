<?php

declare(strict_types=1);

use App\Enums\TaskType;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

use function Pest\Laravel\assertDatabaseHas;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Create a user with the admin role so Filament resources are accessible.
 */
function adminUser(): User
{
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->assignRole('admin');

    return $user;
}

test('a project generates a key from its name', function (): void {
    $project = Project::factory()->create(['name' => 'Task Board App']);

    expect($project->key)->toBe('TBA');
});

test('a project keeps an explicitly provided key', function (): void {
    $project = Project::factory()->create(['name' => 'Task Board App', 'key' => 'MYKEY']);

    expect($project->fresh()->key)->toBe('MYKEY');
});

test('two projects with the same name get unique keys', function (): void {
    $first = Project::factory()->create(['name' => 'Task Board', 'key' => 'TBTA']);
    $second = Project::factory()->create(['name' => 'Task Board']);

    expect($second->key)->not->toBe('TBTA')
        ->and($second->key)->toMatch('/^[A-Z]{3,4}$/');
});

test('tasks in a project get sequential keys', function (): void {
    $project = Project::factory()->create(['key' => 'PROJ']);
    $todoColumn = $project->boardColumns()->where('name', 'To Do')->firstOrFail();
    $doneColumn = $project->boardColumns()->where('name', 'Done')->firstOrFail();

    $first = Task::factory()->for($project)->create(['board_column_id' => $todoColumn->id]);
    $second = Task::factory()->for($project)->create(['board_column_id' => $todoColumn->id]);
    $third = Task::factory()->for($project)->create(['board_column_id' => $doneColumn->id]);

    expect($first->key)->toBe('PROJ-1')
        ->and($second->key)->toBe('PROJ-2')
        ->and($third->key)->toBe('PROJ-3');
});

test('tasks get a position within their board column', function (): void {
    $project = Project::factory()->create(['key' => 'PROJ']);
    $todoColumn = $project->boardColumns()->where('name', 'To Do')->firstOrFail();
    $doneColumn = $project->boardColumns()->where('name', 'Done')->firstOrFail();

    $todoFirst = Task::factory()->for($project)->create(['board_column_id' => $todoColumn->id]);
    $todoSecond = Task::factory()->for($project)->create(['board_column_id' => $todoColumn->id]);
    $doneFirst = Task::factory()->for($project)->create(['board_column_id' => $doneColumn->id]);

    expect($todoFirst->position)->toBe(1)
        ->and($todoSecond->position)->toBe(2)
        ->and($doneFirst->position)->toBe(1);
});

test('a task casts its type to the TaskType enum', function (): void {
    $task = Task::factory()->ofType(TaskType::Bug)->create();

    expect($task->fresh()->type)->toBe(TaskType::Bug);
});

test('a task casts its due date to a Carbon date', function (): void {
    $task = Task::factory()->create(['due_date' => CarbonImmutable::parse('2026-12-25')->toDateString()]);

    expect($task->fresh()->due_date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($task->fresh()->due_date->toDateString())->toBe('2026-12-25');
});

test('a task reporter defaults to the authenticated user', function (): void {
    $user = adminUser();
    $this->actingAs($user);

    $task = Task::factory()->create();

    expect($task->reporter_id)->toBe($user->id)
        ->and($task->reporter->id)->toBe($user->id);
});

test('a filament user can create a project with a key', function (): void {
    $this->actingAs(adminUser());

    Livewire::test(CreateProject::class)
        ->set('data.name', 'Task Board App')
        ->set('data.key', 'TBA')
        ->call('create')
        ->assertHasNoErrors();

    assertDatabaseHas('projects', ['name' => 'Task Board App', 'key' => 'TBA']);
});

test('a filament user can edit a project key', function (): void {
    $this->actingAs(adminUser());
    $project = Project::factory()->create(['key' => 'OLDKEY']);

    Livewire::test(EditProject::class, ['record' => $project->getKey()])
        ->set('data.key', 'NEWKEY')
        ->call('save')
        ->assertHasNoErrors();

    expect($project->fresh()->key)->toBe('NEWKEY');
});

test('a filament user can create a task with type, reporter and due date', function (): void {
    $user = adminUser();
    $this->actingAs($user);
    $project = Project::factory()->create(['key' => 'PROJ']);
    $column = $project->boardColumns()->firstOrFail();

    Livewire::test(CreateTask::class)
        ->set('data.project_id', $project->getKey())
        ->set('data.board_column_id', $column->getKey())
        ->set('data.title', 'Fix the login bug')
        ->set('data.type', TaskType::Bug->value)
        ->set('data.reporter_id', $user->getKey())
        ->set('data.due_date', '2026-12-25')
        ->call('create')
        ->assertHasNoErrors();

    $task = Task::query()->where('title', 'Fix the login bug')->firstOrFail();

    expect($task->key)->toBe('PROJ-1')
        ->and($task->board_column_id)->toBe($column->id)
        ->and($task->type)->toBe(TaskType::Bug)
        ->and($task->reporter_id)->toBe($user->id)
        ->and($task->due_date->toDateString())->toBe('2026-12-25');
});


test('a filament user can edit a task type', function (): void {
    $this->actingAs(adminUser());
    $task = Task::factory()->ofType(TaskType::Task)->create();

    Livewire::test(EditTask::class, ['record' => $task->getKey()])
        ->set('data.type', TaskType::Story->value)
        ->call('save')
        ->assertHasNoErrors();

    expect($task->fresh()->type)->toBe(TaskType::Story);
});
