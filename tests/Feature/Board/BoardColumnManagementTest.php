<?php

declare(strict_types=1);

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    seedWorkspacePermissions();
});

/**
 * Create a user with the board.manage permission and attach them to a
 * project through a fresh team.
 *
 * @return array{user: User, project: Project}
 */
function boardColumnFixture(): array
{
    $role = Role::findOrCreate('board-manager', 'web');
    $role->syncPermissions(['projects.view', 'tasks.view', 'board.manage']);

    $user = User::factory()->create();
    $user->assignRole($role);

    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach($user);

    return ['user' => $user, 'project' => $project];
}

test('a board manager can create a column appended at the end of the board', function (): void {
    ['user' => $user, 'project' => $project] = boardColumnFixture();
    $maxPosition = (int) $project->boardColumns()->max('position');

    $this->actingAs($user)->post(route('board.columns.store', $project), [
        'name' => 'QA Review',
        'color' => 'info',
        'wip_limit' => 5,
        'is_completed' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $column = BoardColumn::where('project_id', $project->id)
        ->where('name', 'QA Review')
        ->sole();

    expect($column->position)->toBe($maxPosition + 1)
        ->and($column->color)->toBe('info')
        ->and($column->wip_limit)->toBe(5)
        ->and($column->is_completed)->toBeFalse();
});

test('board column creation validates the name, color, and wip limit', function (): void {
    ['user' => $user, 'project' => $project] = boardColumnFixture();
    $before = $project->boardColumns()->count();

    $this->actingAs($user)->post(route('board.columns.store', $project), [
        'name' => '',
        'color' => 'rainbow',
        'wip_limit' => 0,
    ])->assertSessionHasErrors(['name', 'color', 'wip_limit']);

    expect(BoardColumn::where('project_id', $project->id)->count())->toBe($before);
});

test('a board manager can update a column name, color, wip limit, and completed status', function (): void {
    ['user' => $user, 'project' => $project] = boardColumnFixture();
    $column = $project->boardColumns()->orderBy('position')->first();

    $this->actingAs($user)
        ->patch(route('board.columns.update', ['project' => $project->id, 'column' => $column->id]), [
            'name' => 'Quality Gate',
            'color' => 'warning',
            'wip_limit' => 3,
            'is_completed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $fresh = $column->fresh();

    expect($fresh->name)->toBe('Quality Gate')
        ->and($fresh->color)->toBe('warning')
        ->and($fresh->wip_limit)->toBe(3)
        ->and($fresh->is_completed)->toBeTrue();
});

test('deleting an empty column removes it and re-sequences the remaining positions', function (): void {
    ['user' => $user, 'project' => $project] = boardColumnFixture();
    $columns = $project->boardColumns()->orderBy('position')->orderBy('id')->get();
    $victim = $columns[1];

    $this->actingAs($user)
        ->delete(route('board.columns.destroy', ['project' => $project->id, 'column' => $victim->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $remaining = $project->boardColumns()
        ->orderBy('position')
        ->orderBy('id')
        ->pluck('position')
        ->all();

    expect(BoardColumn::find($victim->id))->toBeNull()
        ->and($remaining)->toBe(range(1, count($remaining)));
});

test('a column that still contains tasks cannot be deleted', function (): void {
    ['user' => $user, 'project' => $project] = boardColumnFixture();
    $column = $project->boardColumns()->orderBy('position')->first();
    Task::factory()->for($project)->create([
        'board_column_id' => $column->id,
        'position' => 1,
    ]);

    $this->actingAs($user)
        ->delete(route('board.columns.destroy', ['project' => $project->id, 'column' => $column->id]))
        ->assertRedirect()
        ->assertSessionHasErrors('column');

    expect(BoardColumn::find($column->id))->not->toBeNull()
        ->and(Task::where('board_column_id', $column->id)->exists())->toBeTrue();
});

test('a viewer cannot create, update, or delete board columns', function (): void {
    $user = createUserWithRole('viewer');
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach($user);

    $column = $project->boardColumns()->orderBy('position')->first();
    $originalName = $column->name;

    $this->actingAs($user)->post(route('board.columns.store', $project), [
        'name' => 'Not allowed',
        'color' => 'gray',
    ])->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.columns.update', ['project' => $project->id, 'column' => $column->id]), [
            'name' => 'Not allowed',
            'color' => 'gray',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('board.columns.destroy', ['project' => $project->id, 'column' => $column->id]))
        ->assertForbidden();

    expect(BoardColumn::where('name', 'Not allowed')->exists())->toBeFalse()
        ->and($column->fresh()->name)->toBe($originalName);
});

test('a column from another project cannot be updated or deleted', function (): void {
    ['user' => $user, 'project' => $project] = boardColumnFixture();
    $foreignProject = Project::factory()->create();
    $foreignColumn = BoardColumn::factory()->create([
        'project_id' => $foreignProject->id,
        'position' => 1,
    ]);

    $this->actingAs($user)
        ->patch(route('board.columns.update', ['project' => $project->id, 'column' => $foreignColumn->id]), [
            'name' => 'Hijacked',
            'color' => 'gray',
        ])
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('board.columns.destroy', ['project' => $project->id, 'column' => $foreignColumn->id]))
        ->assertNotFound();

    expect($foreignColumn->fresh()->name)->not->toBe('Hijacked');
});
