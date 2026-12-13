<?php

declare(strict_types=1);

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;

/**
 * Seed a member, their team, a project with three board columns, and one
 * task sitting in the first column.
 *
 * @return array{user: User, team: Team, project: Project, todo: BoardColumn, in_progress: BoardColumn, task: Task}
 */
function kanbanFixture(): array
{
    $user = createUserWithRole('member');

    $team = Team::factory()->create(['name' => 'Kanban Team']);
    $team->users()->attach($user);

    $project = Project::factory()->create([
        'name' => 'Website Redesign',
        'key' => 'WEB',
    ]);
    $project->teams()->attach($team);

    $todo = BoardColumn::factory()->create([
        'project_id' => $project->id,
        'name' => 'To Do',
        'position' => 0,
    ]);

    $inProgress = BoardColumn::factory()->create([
        'project_id' => $project->id,
        'name' => 'In Progress',
        'position' => 1,
    ]);

    BoardColumn::factory()->create([
        'project_id' => $project->id,
        'name' => 'Done',
        'position' => 2,
    ]);

    $task = Task::factory()->create([
        'project_id' => $project->id,
        'board_column_id' => $todo->id,
        'position' => 1,
        'title' => 'Fix legacy checkout bug',
        'reporter_id' => $user->id,
    ]);

    return [
        'user' => $user,
        'team' => $team,
        'project' => $project,
        'todo' => $todo,
        'in_progress' => $inProgress,
        'task' => $task,
    ];
}

test('member sees board columns and tasks', function (): void {
    $fixture = kanbanFixture();

    $this->actingAs($fixture['user']);

    visit('/board/'.$fixture['project']->id)
        ->assertSee('Website Redesign')
        ->assertSee('To Do')
        ->assertSee('In Progress')
        ->assertSee('Fix legacy checkout bug')
        ->assertNoJavaScriptErrors();
});

test('member can create a task from a board column', function (): void {
    $fixture = kanbanFixture();

    $this->actingAs($fixture['user']);

    visit('/board/'.$fixture['project']->id)
        ->click('@kanban-add-task-'.$fixture['todo']->id)
        ->assertSee('Create task')
        ->type('#task-title', 'Add payment retry flow')
        ->click('@task-detail-save')
        ->assertSee('Add payment retry flow');

    $this->assertDatabaseHas('tasks', [
        'project_id' => $fixture['project']->id,
        'board_column_id' => $fixture['todo']->id,
        'title' => 'Add payment retry flow',
    ]);
});

test('member can drag a task to another column', function (): void {
    $fixture = kanbanFixture();

    $this->actingAs($fixture['user']);

    visit('/board/'.$fixture['project']->id)
        ->drag(
            '@task-card-'.$fixture['task']->id,
            '@kanban-column-'.$fixture['in_progress']->id,
        );

    expect($fixture['task']->fresh()->board_column_id)
        ->toBe($fixture['in_progress']->id);
});

test('member can update a task from the detail sheet', function (): void {
    $fixture = kanbanFixture();

    $this->actingAs($fixture['user']);

    visit('/board/'.$fixture['project']->id)
        ->click('@task-card-'.$fixture['task']->id)
        ->type('#task-title', 'Fix legacy checkout bug (urgent)')
        ->click('@task-detail-save');

    expect($fixture['task']->fresh()->title)
        ->toBe('Fix legacy checkout bug (urgent)');
});

test('member can delete a task from the detail sheet', function (): void {
    $fixture = kanbanFixture();

    $this->actingAs($fixture['user']);

    visit('/board/'.$fixture['project']->id)
        ->click('@task-card-'.$fixture['task']->id)
        ->click('[aria-label="Delete task"]')
        ->click('@task-detail-delete-confirm');

    $this->assertDatabaseMissing('tasks', ['id' => $fixture['task']->id]);
});
