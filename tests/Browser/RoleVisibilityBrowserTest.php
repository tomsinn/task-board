<?php

declare(strict_types=1);

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;

/**
 * Seed a member, a viewer, and an admin sharing one team and project, plus
 * a task and a wiki page they all have access to.
 *
 * @return array{member: User, viewer: User, admin: User, team: Team, project: Project, column: BoardColumn, task: Task, wikiPage: WikiPage}
 */
function visibilityFixture(): array
{
    $member = createUserWithRole('member');
    $viewer = createUserWithRole('viewer');
    $admin = createUserWithRole('admin');

    $team = Team::factory()->create(['name' => 'Visibility Team']);
    $team->users()->attach([$member, $viewer, $admin]);

    $project = Project::factory()->create([
        'name' => 'Visibility Project',
        'key' => 'VIS',
    ]);
    $project->teams()->attach($team);

    $column = BoardColumn::factory()->create([
        'project_id' => $project->id,
        'name' => 'To Do',
        'position' => 0,
    ]);

    $task = Task::factory()->create([
        'project_id' => $project->id,
        'board_column_id' => $column->id,
        'title' => 'Shared visibility task',
    ]);

    $wikiPage = WikiPage::factory()->create([
        'team_id' => $team->id,
        'author_id' => $member->id,
        'title' => 'Team Handbook',
        'slug' => 'team-handbook',
        'content' => 'Handbook content.',
    ]);

    return [
        'member' => $member,
        'viewer' => $viewer,
        'admin' => $admin,
        'team' => $team,
        'project' => $project,
        'column' => $column,
        'task' => $task,
        'wikiPage' => $wikiPage,
    ];
}

test('member sees time tracking and invoicing navigation', function (): void {
    $fixture = visibilityFixture();

    $this->actingAs($fixture['member']);

    visit('/board/'.$fixture['project']->id)
        ->assertSee('Time Tracking')
        ->assertSee('Invoices')
        ->assertSee('Wiki')
        ->assertCount('[data-testid="board-create-task"]', 1);
});

test('viewer sees board tasks but cannot create or manage tasks', function (): void {
    $fixture = visibilityFixture();

    $this->actingAs($fixture['viewer']);

    visit('/board/'.$fixture['project']->id)
        ->assertSee('Shared visibility task')
        ->assertMissing('@board-create-task')
        ->assertMissing('@board-add-column')
        ->assertMissing('@kanban-add-task-'.$fixture['column']->id)
        ->assertMissing('@kanban-column-settings-'.$fixture['column']->id)
        ->assertDontSee('Time Tracking')
        ->assertDontSee('Invoices');
});

test('viewer can read the wiki but cannot create or edit pages', function (): void {
    $fixture = visibilityFixture();

    $this->actingAs($fixture['viewer']);

    visit('/wiki?team_id='.$fixture['team']->id.'&page=team-handbook')
        ->assertSee('Team Handbook')
        ->assertSee('Handbook content.')
        ->assertMissing('@wiki-edit-button')
        ->assertButtonDisabled('@wiki-create-button');
});

test('admin sees the board with create controls and full navigation', function (): void {
    $fixture = visibilityFixture();

    $this->actingAs($fixture['admin']);

    visit('/board/'.$fixture['project']->id)
        ->assertSee('Shared visibility task')
        ->assertSee('Time Tracking')
        ->assertSee('Invoices')
        ->assertCount('[data-testid="board-create-task"]', 1);
});
