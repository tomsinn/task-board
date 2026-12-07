<?php

declare(strict_types=1);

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
function boardRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a team the given users belong to.
 *
 * @return array{0: Project, 1: Team}
 */
function boardMemberProject(User ...$members): array
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return [$project, $team];
}

test('a team member can view the board for a project they belong to', function (): void {
    boardRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    [$project] = boardMemberProject($user);

    $response = $this->actingAs($user)->get(route('board.show', $project));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('projects', 1)
            ->has('currentProject.board_columns')
            ->where('canEdit', true));
});

test('a non-member cannot view the board or reorder it', function (): void {
    boardRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    [$project] = boardMemberProject();

    $columns = $project->boardColumns()->orderBy('position')->pluck('id');

    $this->actingAs($user)->get(route('board.show', $project))->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.tasks.reorder', $project), [
            'task_id' => Task::factory()->for($project)->create()->id,
            'board_column_id' => $columns->first(),
            'position' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('board.columns.reorder', $project), [
            'column_ids' => $columns->values()->all(),
        ])
        ->assertForbidden();
});

test('admins can view and reorder any project board', function (): void {
    boardRole('admin');
    $user = User::factory()->create();
    $user->assignRole('admin');
    [$project] = boardMemberProject();
    $columns = $project->boardColumns()->orderBy('position')->pluck('id')->values();

    $this->actingAs($user)->get(route('board.show', $project))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('board/show', false)
            ->has('currentProject.board_columns')
            ->where('canEdit', true));

    $reversed = $columns->reverse()->values()->all();

    $this->actingAs($user)
        ->patch(route('board.columns.reorder', $project), ['column_ids' => $reversed])
        ->assertRedirect(route('board.show', $project));

    expect($project->boardColumns()->orderBy('position')->pluck('id')->all())->toEqual($reversed);
});

test('a task can be moved across columns with positions re-indexed', function (): void {
    boardRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    [$project] = boardMemberProject($user);

    $columns = $project->boardColumns()->orderBy('position')->get();
    $todo = $columns[0];
    $inProgress = $columns[1];

    $first = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 1]);
    $second = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 2]);
    $third = Task::factory()->for($project)->create(['board_column_id' => $todo->id, 'position' => 3]);
    $existing = Task::factory()->for($project)->create(['board_column_id' => $inProgress->id, 'position' => 1]);

    $response = $this->actingAs($user)->patch(route('board.tasks.reorder', $project), [
        'task_id' => $third->id,
        'board_column_id' => $inProgress->id,
        'position' => 1,
    ]);

    $response->assertRedirect(route('board.show', $project));

    expect($third->fresh()->board_column_id)->toBe($inProgress->id)
        ->and($third->fresh()->position)->toBe(1)
        ->and($existing->fresh()->position)->toBe(2)
        ->and($first->fresh()->position)->toBe(1)
        ->and($second->fresh()->position)->toBe(2);
});

test('columns can be reordered', function (): void {
    boardRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    [$project] = boardMemberProject($user);

    $columns = $project->boardColumns()->orderBy('position')->pluck('id')->values()->all();
    $reversed = array_reverse($columns);

    $this->actingAs($user)
        ->patch(route('board.columns.reorder', $project), ['column_ids' => $reversed])
        ->assertRedirect(route('board.show', $project));

    expect($project->boardColumns()->orderBy('position')->pluck('id')->all())->toEqual($reversed);
});

test('tasks and columns from other projects cannot be used for reordering', function (): void {
    boardRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');
    [$project] = boardMemberProject($user);

    [$otherProject] = boardMemberProject();
    $otherColumn = $otherProject->boardColumns()->orderBy('position')->first();
    $otherTask = Task::factory()->for($otherProject)->create();

    $this->actingAs($user)->patch(route('board.tasks.reorder', $project), [
        'task_id' => $otherTask->id,
        'board_column_id' => $otherColumn->id,
        'position' => 1,
    ])->assertSessionHasErrors(['task_id', 'board_column_id']);

    $this->actingAs($user)->patch(route('board.columns.reorder', $project), [
        'column_ids' => [$otherColumn->id],
    ])->assertSessionHasErrors(['column_ids.0']);
});
