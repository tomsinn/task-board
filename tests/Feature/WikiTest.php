<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

/**
 * Create a team with the given users attached as members.
 */
function wikiTeam(User ...$members): Team
{
    $team = Team::factory()->create();

    if ($members !== []) {
        $team->users()->attach(collect($members)->pluck('id'));
    }

    return $team;
}

/**
 * Create a user assigned the given wiki-capable role.
 */
function wikiUser(string $role = 'member'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('guests are redirected to login when visiting the wiki', function (): void {
    $this->get(route('wiki.index'))
        ->assertRedirect(route('login'));
});

test('wiki index renders the team page tree and prefers a pinned page as the active page', function (): void {
    $user = wikiUser('viewer');
    $team = wikiTeam($user);

    $root = WikiPage::factory()->for($team)->create(['title' => 'Onboarding', 'slug' => 'onboarding']);
    WikiPage::factory()->childOf($root)->create(['title' => 'Setup', 'slug' => 'setup']);
    WikiPage::factory()->for($team)->pinned()->create(['title' => 'Pinned Guide', 'slug' => 'pinned-guide']);

    $this->actingAs($user)
        ->get(route('wiki.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wiki/index', false)
            ->where('activeTeamId', $team->getKey())
            ->has('teams', 1)
            ->where('teams.0.id', $team->getKey())
            ->has('tree', 2)
            ->where('tree.0.slug', 'onboarding')
            ->where('tree.0.children.0.slug', 'setup')
            ->where('activePage.slug', 'pinned-guide'));
});

test('wiki index resolves the selected page by slug or id', function (): void {
    $user = wikiUser('viewer');
    $team = wikiTeam($user);

    $root = WikiPage::factory()->for($team)->create(['title' => 'Onboarding', 'slug' => 'onboarding']);
    $child = WikiPage::factory()->childOf($root)->create(['title' => 'Setup', 'slug' => 'setup']);

    $this->actingAs($user)
        ->get(route('wiki.index', ['page' => 'setup']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wiki/index', false)
            ->where('activePage.slug', 'setup')
            ->where('activePage.parent_id', $root->getKey()));

    $this->actingAs($user)
        ->get(route('wiki.index', ['page' => (string) $child->getKey()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wiki/index', false)
            ->where('activePage.slug', 'setup'));
});

test('wiki index falls back to a visible team when the requested team is not visible', function (): void {
    $user = wikiUser('viewer');
    $team = wikiTeam($user);
    $hiddenTeam = Team::factory()->create();
    WikiPage::factory()->for($hiddenTeam)->create(['title' => 'Hidden Page', 'slug' => 'hidden-page']);

    $this->actingAs($user)
        ->get(route('wiki.index', ['team_id' => $hiddenTeam->getKey()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wiki/index', false)
            ->where('activeTeamId', $team->getKey())
            ->has('tree', 0)
            ->where('activePage', null));
});

test('wiki index renders an empty state when the user has no teams', function (): void {
    $user = wikiUser('viewer');

    $this->actingAs($user)
        ->get(route('wiki.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wiki/index', false)
            ->where('activeTeamId', null)
            ->has('teams', 0)
            ->has('tree', 0)
            ->where('activePage', null));
});

test('users can create root and nested pages with unique team scoped slugs', function (): void {
    $user = wikiUser();
    $team = wikiTeam($user);

    $this->actingAs($user)
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'Onboarding'])
        ->assertRedirect();

    $first = WikiPage::query()->where('team_id', $team->getKey())->orderBy('id')->firstOrFail();

    expect($first->slug)->toBe('onboarding')
        ->and($first->position)->toBe(1)
        ->and((int) $first->author_id)->toBe((int) $user->getKey())
        ->and((int) $first->updated_by_id)->toBe((int) $user->getKey());

    $this->actingAs($user)
        ->from(route('wiki.index'))
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'Onboarding'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('wiki.index'));

    $second = WikiPage::query()->where('team_id', $team->getKey())->where('slug', 'onboarding-2')->firstOrFail();

    expect($second->position)->toBe(2);

    $this->actingAs($user)
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'Onboarding', 'parent_id' => $first->getKey()])
        ->assertRedirect();

    $child = WikiPage::query()->where('parent_id', $first->getKey())->firstOrFail();

    expect($child->slug)->toBe('onboarding-3')
        ->and($child->position)->toBe(1);
});

test('updating a page regenerates its slug when the title changes', function (): void {
    $user = wikiUser();
    $team = wikiTeam($user);
    $page = WikiPage::factory()->for($team)->create(['title' => 'Onboarding', 'slug' => 'onboarding']);

    $this->actingAs($user)
        ->patch(route('wiki.update', $page), ['title' => 'Getting Started', 'content' => 'Updated body'])
        ->assertRedirect();

    $page->refresh();

    expect($page->slug)->toBe('getting-started')
        ->and($page->content)->toBe('Updated body')
        ->and((int) $page->updated_by_id)->toBe((int) $user->getKey());

    $this->actingAs($user)
        ->patch(route('wiki.update', $page), ['title' => 'Getting Started'])
        ->assertSessionHasNoErrors();

    expect($page->refresh()->slug)->toBe('getting-started');
});

test('pages cannot be reparented under themselves or their descendants', function (): void {
    $user = wikiUser();
    $team = wikiTeam($user);
    $root = WikiPage::factory()->for($team)->create(['title' => 'Root', 'slug' => 'root']);
    $child = WikiPage::factory()->childOf($root)->create(['title' => 'Child', 'slug' => 'child']);
    $grandChild = WikiPage::factory()->childOf($child)->create(['title' => 'Grandchild', 'slug' => 'grandchild']);

    $this->actingAs($user)
        ->patch(route('wiki.update', $root), ['title' => 'Root', 'parent_id' => $root->getKey()])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($user)
        ->patch(route('wiki.update', $root), ['title' => 'Root', 'parent_id' => $child->getKey()])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($user)
        ->patch(route('wiki.update', $root), ['title' => 'Root', 'parent_id' => $grandChild->getKey()])
        ->assertSessionHasErrors('parent_id');

    expect($root->refresh()->parent_id)->toBeNull();
});

test('deleting a page promotes its children to the deleted page parent', function (): void {
    $user = wikiUser();
    $team = wikiTeam($user);
    $root = WikiPage::factory()->for($team)->create(['title' => 'Root', 'slug' => 'root', 'position' => 1]);
    $middle = WikiPage::factory()->childOf($root)->create(['title' => 'Middle', 'slug' => 'middle', 'position' => 2]);
    WikiPage::factory()->childOf($root)->create(['title' => 'Sibling', 'slug' => 'sibling', 'position' => 3]);
    $grandChild = WikiPage::factory()->childOf($middle)->create(['title' => 'Grandchild', 'slug' => 'grandchild']);

    $this->actingAs($user)
        ->delete(route('wiki.destroy', $root))
        ->assertRedirect();

    expect(WikiPage::query()->find($root->getKey()))->toBeNull()
        ->and($middle->refresh()->parent_id)->toBeNull()
        ->and($middle->position)->toBe(2)
        ->and($grandChild->refresh()->parent_id)->toBe($middle->getKey());
});

test('users cannot manage wiki pages in teams they do not belong to', function (): void {
    $user = wikiUser();
    $team = wikiTeam(User::factory()->create());
    $page = WikiPage::factory()->for($team)->create();

    $this->actingAs($user)
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'Sneak In'])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('wiki.update', $page), ['title' => 'Hacked'])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('wiki.destroy', $page))
        ->assertForbidden();

    expect(WikiPage::query()->where('team_id', $team->getKey())->count())->toBe(1);
});

test('wiki pages appear in global search scoped to visible teams', function (): void {
    $user = wikiUser('viewer');
    $team = wikiTeam($user);

    $page = WikiPage::factory()->for($team)->create([
        'title' => 'Onboarding Guide',
        'slug' => 'onboarding-guide',
        'content' => 'Welcome aboard the team wiki',
    ]);
    WikiPage::factory()->for(Team::factory())->create(['title' => 'Onboarding Secrets', 'slug' => 'onboarding-secrets']);

    $response = $this->actingAs($user)->getJson(route('search', ['q' => 'onboarding']));

    $response->assertOk()
        ->assertJsonCount(1, 'wiki')
        ->assertJsonPath('wiki.0.id', $page->getKey())
        ->assertJsonPath('wiki.0.team_id', $team->getKey())
        ->assertJsonPath('wiki.0.url', route('wiki.index', ['team_id' => $team->getKey(), 'page' => 'onboarding-guide']));

    $contentResponse = $this->actingAs($user)->getJson(route('search', ['q' => 'welcome']));

    $contentResponse->assertOk()
        ->assertJsonCount(1, 'wiki')
        ->assertJsonPath('wiki.0.id', $page->getKey());
});
