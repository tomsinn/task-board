<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;

/**
 * Seed a member, their team, and a project they can track time against.
 *
 * @return array{user: User, team: Team, project: Project}
 */
function timerFixture(): array
{
    $user = createUserWithRole('member');

    $team = Team::factory()->create(['name' => 'Time Team']);
    $team->users()->attach($user);

    $project = Project::factory()->create([
        'name' => 'Mobile App',
        'key' => 'MOB',
    ]);
    $project->teams()->attach($team);

    return [
        'user' => $user,
        'team' => $team,
        'project' => $project,
    ];
}

test('member can start a timer from the time entries page', function (): void {
    $fixture = timerFixture();

    $this->actingAs($fixture['user']);

    visit('/time-entries')
        ->assertPresent('@timer-start-form')
        ->type('#timer-description', 'Polishing the onboarding flow')
        ->click('@timer-start-button')
        // The running timer replaces the start form once the start
        // request has been processed, which also guarantees the entry
        // exists before we assert against the database.
        ->assertPresent('@global-timer-running');

    $entry = TimeEntry::query()
        ->where('user_id', $fixture['user']->id)
        ->latest('id')
        ->first();

    expect($entry)->not->toBeNull()
        ->and($entry->project_id)->toBe($fixture['project']->id)
        ->and($entry->description)->toBe('Polishing the onboarding flow')
        ->and($entry->ended_at)->toBeNull()
        ->and($entry->is_billable)->toBeTrue();

    visit('/time-entries')
        ->assertMissing('@timer-start-form')
        ->assertNoJavaScriptErrors();
});

test('member can stop a running timer and the entry is completed', function (): void {
    $fixture = timerFixture();

    $this->actingAs($fixture['user']);

    $entry = TimeEntry::factory()->running()->create([
        'user_id' => $fixture['user']->id,
        'project_id' => $fixture['project']->id,
        'description' => 'Refactoring the sync engine',
    ]);

    visit('/time-entries')
        ->assertPresent('@global-timer-running')
        ->click('@global-timer-stop')
        // The stop request completes and the running clock disappears
        // before the entry is checked in the database.
        ->assertMissing('@global-timer-stop');

    $entry->refresh();

    expect($entry->ended_at)->not->toBeNull()
        ->and($entry->duration_seconds)->toBeGreaterThanOrEqual(0);

    visit('/time-entries')
        ->assertPresent('@timer-start-form');
});
