<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

test('role access matrix across all workspace routes', function (string $role, array $expectedStatuses): void {
    $team = Team::factory()->create();
    $project = Project::factory()->create();
    $project->teams()->attach($team);

    $client = Client::factory()->for($team)->create();
    $invoice = Invoice::factory()->for($team)->for($client)->create();
    $wikiPage = WikiPage::factory()->for($team)->create();

    $user = User::factory()->create();
    $user->assignRole($role);
    $team->users()->attach($user);

    $routes = [
        'board' => route('board.show', $project),
        'backlog' => route('board.backlog', $project),
        'time-entries' => route('time-entries.index'),
        'wiki' => route('wiki.index', ['team_id' => $team->id, 'page' => $wikiPage->slug]),
        'clients' => route('clients.index'),
        'invoices' => route('invoices.index'),
        'invoice-show' => route('invoices.show', $invoice),
    ];

    foreach ($routes as $key => $url) {
        $this->actingAs($user)
            ->get($url)
            ->assertStatus($expectedStatuses[$key]);
    }
})->with([
    'editor' => ['editor', [
        'board' => 200,
        'backlog' => 200,
        'time-entries' => 200,
        'wiki' => 200,
        'clients' => 200,
        'invoices' => 200,
        'invoice-show' => 200,
    ]],
    'member' => ['member', [
        'board' => 200,
        'backlog' => 200,
        'time-entries' => 200,
        'wiki' => 200,
        'clients' => 200,
        'invoices' => 200,
        'invoice-show' => 200,
    ]],
    'viewer' => ['viewer', [
        'board' => 200,
        'backlog' => 200,
        'time-entries' => 403,
        'wiki' => 200,
        'clients' => 403,
        'invoices' => 403,
        'invoice-show' => 403,
    ]],
]);
