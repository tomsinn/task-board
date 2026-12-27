<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;

/**
 * Seed a member, their team, and one wiki page in that team.
 *
 * @return array{user: User, team: Team, page: WikiPage}
 */
function wikiFixture(): array
{
    $user = createUserWithRole('member');

    $team = Team::factory()->create(['name' => 'Docs Team']);
    $team->users()->attach($user);

    $page = WikiPage::factory()->create([
        'team_id' => $team->id,
        'author_id' => $user->id,
        'title' => 'Onboarding Guide',
        'slug' => 'onboarding-guide',
        'content' => 'Original onboarding content.',
    ]);

    return [
        'user' => $user,
        'team' => $team,
        'page' => $page,
    ];
}

test('member can create a wiki page', function (): void {
    $fixture = wikiFixture();

    $this->actingAs($fixture['user']);

    visit('/wiki')
        ->click('@wiki-create-button')
        ->type('#create-wiki-title', 'Incident Runbook')
        ->type('#create-wiki-content', 'Steps to follow during an incident.')
        ->click('@confirm-create-wiki-page');

    $this->assertDatabaseHas('wiki_pages', [
        'team_id' => $fixture['team']->id,
        'title' => 'Incident Runbook',
    ]);
});

test('member can edit a wiki page', function (): void {
    $fixture = wikiFixture();

    $this->actingAs($fixture['user']);

    visit('/wiki?team_id='.$fixture['team']->id.'&page=onboarding-guide')
        ->assertSee('Onboarding Guide')
        ->assertSee('Original onboarding content.')
        ->click('@wiki-edit-button')
        ->type('#wiki-content', 'Updated onboarding content.')
        ->click('@wiki-save-button');

    expect($fixture['page']->fresh()->content)
        ->toBe('Updated onboarding content.');
});

it('closes the wiki page editor when navigating to another page from the sidebar', function (): void {
    seedWorkspacePermissions();
    $admin = createUserWithRole('admin');
    $team = Team::factory()->create(['name' => 'Engineering']);
    $admin->teams()->attach($team);

    $firstPage = WikiPage::factory()->create([
        'team_id' => $team->id,
        'author_id' => $admin->id,
        'title' => 'First Handbook',
        'slug' => 'first-handbook',
        'content' => 'Initial handbook content.',
        'is_pinned' => true,
        'position' => 0,
    ]);

    $secondPage = WikiPage::factory()->create([
        'team_id' => $team->id,
        'author_id' => $admin->id,
        'title' => 'Second Runbook',
        'slug' => 'second-runbook',
        'content' => 'Second runbook content.',
        'is_pinned' => false,
        'position' => 1,
    ]);

    $this->actingAs($admin);

    $page = visit(route('wiki.index', ['team_id' => $team->id, 'page' => $firstPage->slug]));

    $page->assertSee('First Handbook')
        ->click('[data-testid="wiki-edit-button"]')
        ->assertVisible('[data-testid="wiki-page-editor"]')
        ->assertValue('[data-testid="wiki-title-input"]', 'First Handbook')
        ->click("[data-testid=\"wiki-tree-node-{$secondPage->id}\"]")
        ->assertMissing('[data-testid="wiki-page-editor"]')
        ->assertSee('Second Runbook')
        ->assertSee('Second runbook content.');
});
