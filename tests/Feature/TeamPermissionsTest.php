<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    seedWorkspacePermissions();
});

/**
 * Create a team with the given users attached as members.
 */
function teamsTestTeam(User ...$members): Team
{
    $team = Team::factory()->create();

    if ($members !== []) {
        $team->users()->attach(collect($members)->pluck('id'));
    }

    return $team;
}

test('guests are redirected to login when visiting the teams page', function (): void {
    $this->get(route('teams.index'))
        ->assertRedirect(route('login'));
});

test('a viewer only sees the teams they belong to', function (): void {
    $viewer = createUserWithRole('viewer');
    $ownTeam = teamsTestTeam($viewer);
    Team::factory()->create();

    $this->actingAs($viewer)
        ->get(route('teams.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('teams', 1)
            ->where('teams.0.id', $ownTeam->getKey())
            ->where('can.create', false));
});

test('a member only sees the teams they belong to', function (): void {
    $member = createUserWithRole('member');
    $ownTeam = teamsTestTeam($member);
    Team::factory()->create();

    $this->actingAs($member)
        ->get(route('teams.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('teams', 1)
            ->where('teams.0.id', $ownTeam->getKey()));
});

test('an admin sees every team', function (): void {
    $admin = createUserWithRole('admin');
    Team::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('teams.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('teams', 2)
            ->where('can.create', true));
});

test('a viewer cannot create, update, or delete teams', function (): void {
    $viewer = createUserWithRole('viewer');
    $team = teamsTestTeam($viewer);

    $this->actingAs($viewer)->post(route('teams.store'), ['name' => 'New Team'])->assertForbidden();
    $this->actingAs($viewer)->patch(route('teams.update', $team), ['name' => 'Renamed'])->assertForbidden();
    $this->actingAs($viewer)->delete(route('teams.destroy', $team))->assertForbidden();

    expect(Team::find($team->getKey()))->not->toBeNull();
});

test('a member cannot create, update, or delete teams', function (): void {
    $member = createUserWithRole('member');
    $team = teamsTestTeam($member);

    $this->actingAs($member)->post(route('teams.store'), ['name' => 'New Team'])->assertForbidden();
    $this->actingAs($member)->patch(route('teams.update', $team), ['name' => 'Renamed'])->assertForbidden();
    $this->actingAs($member)->delete(route('teams.destroy', $team))->assertForbidden();

    expect($team->fresh()?->name)->toBe($team->name);
});

test('an admin can create a team and sync its members', function (): void {
    $admin = createUserWithRole('admin');
    $member = createUserWithRole('member');

    $this->actingAs($admin)
        ->post(route('teams.store'), ['name' => 'Platform Team', 'member_ids' => [$member->getKey()]])
        ->assertRedirect();

    $team = Team::where('name', 'Platform Team')->firstOrFail();

    expect($team->users()->pluck('users.id')->all())->toBe([$member->getKey()]);
});

test('an admin can update a team name and members', function (): void {
    $admin = createUserWithRole('admin');
    $member = createUserWithRole('member');
    $team = teamsTestTeam($admin);

    $this->actingAs($admin)
        ->patch(route('teams.update', $team), [
            'name' => 'Platform Team Renamed',
            'member_ids' => [$admin->getKey(), $member->getKey()],
        ])
        ->assertRedirect();

    $updated = $team->fresh();

    expect($updated->name)->toBe('Platform Team Renamed')
        ->and($updated->users()->pluck('users.id')->sort()->values()->all())->toBe([$admin->getKey(), $member->getKey()]);
});

test('an admin can delete a team and detach its pivot rows', function (): void {
    $admin = createUserWithRole('admin');
    $member = createUserWithRole('member');
    $team = teamsTestTeam($admin, $member);

    $this->actingAs($admin)
        ->delete(route('teams.destroy', $team))
        ->assertRedirect();

    expect(Team::find($team->getKey()))->toBeNull()
        ->and($team->users()->exists())->toBeFalse();
});
