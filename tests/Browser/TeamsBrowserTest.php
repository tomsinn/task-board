<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;

/**
 * Seed a viewer, an admin, and a selectable member user sharing two
 * teams: one the viewer belongs to and one only the admin belongs to.
 *
 * @return array{viewer: User, admin: User, member: User, viewerTeam: Team, adminTeam: Team}
 */
function teamsFixture(): array
{
    $viewer = createUserWithRole('viewer');
    $admin = createUserWithRole('admin');
    $member = createUserWithRole('member');

    $viewerTeam = Team::factory()->create(['name' => 'Viewer Team']);
    $viewerTeam->users()->attach($viewer);

    $adminTeam = Team::factory()->create(['name' => 'Admin Team']);
    $adminTeam->users()->attach([$admin, $member]);

    return [
        'viewer' => $viewer,
        'admin' => $admin,
        'member' => $member,
        'viewerTeam' => $viewerTeam,
        'adminTeam' => $adminTeam,
    ];
}

test('viewer sees the teams navigation and only their assigned team without management controls', function (): void {
    $fixture = teamsFixture();

    $this->actingAs($fixture['viewer']);

    visit('/teams')
        ->assertSeeIn('[data-sidebar="menu"] a[href="/teams"]', 'Teams')
        ->assertSee('Viewer Team')
        ->assertDontSee('Admin Team')
        ->assertMissing('@new-team-button')
        ->assertMissing('@team-edit-'.$fixture['viewerTeam']->id)
        ->assertMissing('@team-delete-'.$fixture['viewerTeam']->id);
});

test('admin can create a team with selected members', function (): void {
    $fixture = teamsFixture();

    $this->actingAs($fixture['admin']);

    visit('/teams')
        ->click('@new-team-button')
        ->assertPresent('#team-name')
        ->type('#team-name', 'Operations Guild')
        ->click('@team-member-option-'.$fixture['member']->id)
        ->click('@team-submit')
        ->assertMissing('@team-submit');

    $team = Team::query()->where('name', 'Operations Guild')->first();

    expect($team)->not->toBeNull()
        ->and($team->users()->whereKey($fixture['member'])->exists())->toBeTrue()
        ->and($team->users()->whereKey($fixture['admin'])->exists())->toBeFalse();
});

test('admin can edit a team name and membership', function (): void {
    $fixture = teamsFixture();

    $team = Team::factory()->create(['name' => 'Edit Target']);
    $team->users()->attach($fixture['member']);

    $this->actingAs($fixture['admin']);

    visit('/teams')
        ->click('@team-edit-'.$team->id)
        ->assertPresent('#team-name')
        ->clear('#team-name')
        ->type('#team-name', 'Edit Target Renamed')
        ->click('@team-member-option-'.$fixture['viewer']->id)
        ->click('@team-submit')
        ->assertMissing('@team-submit')
        ->assertSee('Edit Target Renamed');

    expect($team->fresh()->name)->toBe('Edit Target Renamed')
        ->and($team->fresh()->users()->whereKey($fixture['member'])->exists())->toBeTrue()
        ->and($team->fresh()->users()->whereKey($fixture['viewer'])->exists())->toBeTrue();
});

test('admin can delete a team after confirming', function (): void {
    $fixture = teamsFixture();

    $team = Team::factory()->create(['name' => 'Doomed Team']);
    $team->users()->attach($fixture['member']);

    $this->actingAs($fixture['admin']);

    visit('/teams')
        ->click('@team-delete-'.$team->id)
        ->click('@team-delete-confirm-'.$team->id)
        ->assertMissing('@team-card-'.$team->id);

    expect(Team::query()->whereKey($team->id)->exists())->toBeFalse();
});
