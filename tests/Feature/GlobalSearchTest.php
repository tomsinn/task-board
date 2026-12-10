<?php

declare(strict_types=1);

use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given role exists.
 */
function searchRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

/**
 * Create a project attached to a new team containing the given users.
 *
 * @param  array<string, mixed>  $attributes
 * @return array{0: Project, 1: Team}
 */
function searchProjectWithTeam(array $attributes, User ...$members): array
{
    $project = Project::factory()->create($attributes);
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return [$project, $team];
}

test('guests are redirected to login when searching', function (): void {
    $this->get(route('search', ['q' => 'alpha']))
        ->assertRedirect(route('login'));
});

test('queries shorter than two characters return empty results', function (): void {
    $user = User::factory()->create();
    [$project] = searchProjectWithTeam(['name' => 'Alpha Portal', 'key' => 'ALPHA'], $user);
    Epic::factory()->for($project)->create(['name' => 'Alpha Roadmap']);
    Task::factory()->for($project)->create(['title' => 'Alpha login bug']);

    $response = $this->actingAs($user)->getJson(route('search', ['q' => 'a']));

    $response->assertOk()
        ->assertJson(['projects' => [], 'epics' => [], 'tasks' => []]);
});

test('search matches visible projects by name and key and their epics and tasks', function (): void {
    searchRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');

    [$visible] = searchProjectWithTeam(['name' => 'Alpha Portal', 'key' => 'ALPHA'], $user);
    [$hidden] = searchProjectWithTeam(['name' => 'Alpha Backup', 'key' => 'BETA']);

    $visibleEpic = Epic::factory()->for($visible)->create(['name' => 'Alpha Roadmap']);
    Epic::factory()->for($hidden)->create(['name' => 'Alpha Hidden Epic']);

    $visibleTask = Task::factory()->for($visible)->create(['title' => 'Alpha login bug']);
    $keyOnlyTask = Task::factory()->for($visible)->create(['title' => 'Refactor the parser']);
    Task::factory()->for($hidden)->create(['title' => 'Alpha hidden task']);

    $response = $this->actingAs($user)->getJson(route('search', ['q' => 'alpha']));

    $response->assertOk()
        ->assertJsonCount(1, 'projects')
        ->assertJsonPath('projects.0.id', $visible->id)
        ->assertJsonPath('projects.0.key', 'ALPHA')
        ->assertJsonCount(1, 'epics')
        ->assertJsonPath('epics.0.id', $visibleEpic->id)
        ->assertJsonCount(2, 'tasks')
        ->assertJsonPath('tasks.0.id', $keyOnlyTask->id)
        ->assertJsonPath('tasks.1.id', $visibleTask->id);
});

test('admins and super admins can search across all projects', function (string $role): void {
    searchRole($role);
    $user = User::factory()->create();
    $user->assignRole($role);

    $project = Project::factory()->create(['name' => 'Alpha Portal']);
    Epic::factory()->for($project)->create(['name' => 'Alpha Roadmap']);
    Task::factory()->for($project)->create(['title' => 'Alpha login bug']);

    $response = $this->actingAs($user)->getJson(route('search', ['q' => 'alpha']));

    $response->assertOk()
        ->assertJsonCount(1, 'projects')
        ->assertJsonPath('projects.0.name', 'Alpha Portal')
        ->assertJsonCount(1, 'epics')
        ->assertJsonCount(1, 'tasks');
})->with(['as admin' => ['admin'], 'as super admin' => ['super-admin']]);
