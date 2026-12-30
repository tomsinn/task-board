<?php

declare(strict_types=1);

use App\Actions\Dashboard\BuildAdminDashboardMetricsAction;
use App\Models\BoardColumn;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TimeEntry;

it('computes unbilled work using project and client rate fallbacks', function (): void {
    $ratedProject = Project::factory()->create(['hourly_rate_cents' => 15000]);

    $client = Client::factory()->create(['default_hourly_rate_cents' => 12000]);
    $fallbackProject = Project::factory()->create(['hourly_rate_cents' => null, 'client_id' => $client->getKey()]);

    $unratedClient = Client::factory()->create(['default_hourly_rate_cents' => 0]);
    $unratedProject = Project::factory()->create(['hourly_rate_cents' => null, 'client_id' => $unratedClient->getKey()]);

    TimeEntry::factory()->for($ratedProject)->create(['duration_seconds' => 3600]);
    TimeEntry::factory()->for($fallbackProject)->create(['duration_seconds' => 1800]);
    TimeEntry::factory()->for($unratedProject)->create(['duration_seconds' => 3600]);

    // Excluded: not billable, already invoiced, or still running.
    TimeEntry::factory()->for($ratedProject)->nonBillable()->create(['duration_seconds' => 3600]);
    TimeEntry::factory()->for($ratedProject)->create([
        'duration_seconds' => 3600,
        'invoice_id' => Invoice::factory()->create()->getKey(),
    ]);
    TimeEntry::factory()->for($ratedProject)->create(['ended_at' => null, 'duration_seconds' => 0]);

    $metrics = app(BuildAdminDashboardMetricsAction::class)->execute();

    expect($metrics['unbilled_cents'])->toBe(21000)
        ->and($metrics['unbilled_hours'])->toBe(2.5);
});

it('aggregates receivables, sprints, and open task counts', function (): void {
    Invoice::factory()->sent()->create(['total_cents' => 50000, 'due_date' => now()->addDays(5)->toDateString()]);
    Invoice::factory()->sent()->create(['total_cents' => 30000, 'due_date' => now()->subDay()->toDateString()]);
    Invoice::factory()->create(['total_cents' => 99000]);
    Invoice::factory()->paid()->create(['total_cents' => 10000]);

    $project = Project::factory()->create();
    Sprint::factory()->for($project)->active()->create();
    Sprint::factory()->for($project)->active()->create();
    Sprint::factory()->for($project)->create();

    $openColumn = BoardColumn::factory()->create([
        'project_id' => $project->getKey(),
        'position' => 1,
    ]);
    $doneColumn = BoardColumn::factory()->create([
        'project_id' => $project->getKey(),
        'position' => 2,
        'is_completed' => true,
    ]);

    Task::factory()->for($project)->create(['board_column_id' => $openColumn->getKey()]);
    Task::factory()->for($project)->create(['board_column_id' => $openColumn->getKey()]);
    Task::factory()->for($project)->create(['board_column_id' => $doneColumn->getKey()]);

    $metrics = app(BuildAdminDashboardMetricsAction::class)->execute();

    expect($metrics['sent_receivables_cents'])->toBe(80000)
        ->and($metrics['overdue_receivables_cents'])->toBe(30000)
        ->and($metrics['draft_invoices_count'])->toBe(1)
        ->and($metrics['active_sprints_count'])->toBe(2)
        ->and($metrics['open_tasks_count'])->toBe(2);
});

it('renders the custom admin dashboard for an admin user', function (): void {
    $admin = createUserWithRole('admin');

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Unbilled Work')
        ->assertSee('Open Receivables')
        ->assertSee('Logged This Week')
        ->assertSee('Active Sprints')
        ->assertSee('Revenue & Collections')
        ->assertSee('Hours by Project');
});

it('renders quick navigation links on the admin dashboard', function (): void {
    $admin = createUserWithRole('admin');

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Landing Page')
        ->assertSee('Documentation')
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('href="'.url('/docs').'"', false);
});

it('surfaces actionable invoices and stale timers on the admin dashboard', function (): void {
    $admin = createUserWithRole('admin');

    $client = Client::factory()->create(['name' => 'Acme Corp']);
    Invoice::factory()->create([
        'client_id' => $client->getKey(),
        'invoice_number' => 'INV-2026-9999',
        'total_cents' => 28350,
    ]);

    $trackedBy = createUserWithRole('member');
    $project = Project::factory()->create(['name' => 'Atlas Migration']);
    TimeEntry::factory()->create([
        'user_id' => $trackedBy->getKey(),
        'project_id' => $project->getKey(),
        'started_at' => now()->subHours(10),
        'ended_at' => null,
        'duration_seconds' => 0,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('INV-2026-9999')
        ->assertSee('Acme Corp')
        ->assertSee('$283.50')
        ->assertSee($trackedBy->name)
        ->assertSee('Atlas Migration');
});
