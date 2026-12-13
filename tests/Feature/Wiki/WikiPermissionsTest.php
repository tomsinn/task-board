<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

/**
 * Create a role with the given permissions.
 */
function wikiPermissionsRole(string $role, array $permissions): Role
{
    $created = Role::findOrCreate($role, 'web');
    $created->syncPermissions($permissions);

    return $created;
}

/**
 * Create a team with the given users attached as members.
 */
function wikiPermissionsTeam(User ...$members): Team
{
    $team = Team::factory()->create();

    if ($members !== []) {
        $team->users()->attach(collect($members)->pluck('id'));
    }

    return $team;
}

test('a user without wiki view permission cannot access the wiki', function (): void {
    $user = User::factory()->create();
    $user->assignRole(wikiPermissionsRole('wiki-outsider', ['projects.view']));

    $this->actingAs($user)->get(route('wiki.index'))->assertForbidden();
});

test('a viewer can browse the wiki but cannot create, update, or delete pages', function (): void {
    $user = User::factory()->create();
    $user->assignRole('viewer');
    $team = wikiPermissionsTeam($user);
    $page = WikiPage::factory()->for($team)->create();

    $this->actingAs($user)->get(route('wiki.index'))->assertOk();

    $this->actingAs($user)
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'Not Allowed'])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('wiki.update', $page), ['title' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('wiki.destroy', $page))
        ->assertForbidden();

    expect(WikiPage::find($page->getKey()))->not->toBeNull();
});

test('a user who can create and update wiki pages cannot delete them', function (): void {
    $user = User::factory()->create();
    $user->assignRole(wikiPermissionsRole('wiki-author', ['wiki.view', 'wiki.create', 'wiki.update']));
    $team = wikiPermissionsTeam($user);

    $this->actingAs($user)
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'New Page'])
        ->assertRedirect();

    $page = WikiPage::query()->sole();

    $this->actingAs($user)
        ->patch(route('wiki.update', $page), ['title' => 'Renamed Page'])
        ->assertRedirect();

    expect($page->refresh()->title)->toBe('Renamed Page');

    $this->actingAs($user)
        ->delete(route('wiki.destroy', $page))
        ->assertForbidden();

    expect(WikiPage::find($page->getKey()))->not->toBeNull();
});

test('a super-admin without team membership can view and create wiki pages for any team', function (): void {
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    $team = Team::factory()->create();

    expect($user->teams()->exists())->toBeFalse();

    $this->actingAs($user)->get(route('wiki.index'))->assertOk();

    $this->actingAs($user)
        ->post(route('wiki.store'), ['team_id' => $team->getKey(), 'title' => 'Super Page'])
        ->assertRedirect();

    expect(WikiPage::query()->sole()->team_id)->toBe($team->getKey());
});
