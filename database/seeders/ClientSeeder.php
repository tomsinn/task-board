<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $platformTeam = Team::query()->where('name', 'Platform Engineering')->first();
        $growthTeam = Team::query()->where('name', 'Growth & Analytics')->first();

        if ($platformTeam === null || $growthTeam === null) {
            return;
        }

        $acme = Client::firstOrCreate(
            ['name' => 'Acme Corporation'],
            [
                'team_id' => $platformTeam->getKey(),
                'email' => 'billing@acme.example.com',
                'company_name' => 'Acme Corporation',
                'address' => '500 Market Street, San Francisco, CA',
                'default_hourly_rate_cents' => 12500,
                'currency' => 'USD',
                'notes' => 'Net 30 payment terms.',
            ]
        );

        $globex = Client::firstOrCreate(
            ['name' => 'Globex Inc'],
            [
                'team_id' => $growthTeam->getKey(),
                'email' => 'accounts@globex.example.com',
                'company_name' => 'Globex Incorporated',
                'address' => '12 Explorer Way, Austin, TX',
                'default_hourly_rate_cents' => 15000,
                'currency' => 'USD',
                'notes' => null,
            ]
        );

        $this->linkDemoProjects($acme, $globex);
        $this->seedUnbilledTimeEntries();
    }

    /**
     * Attach the demo clients to the seeded projects that are not billed yet.
     */
    private function linkDemoProjects(Client $acme, Client $globex): void
    {
        $portal = Project::query()->where('key', 'PORT')->first();

        if ($portal !== null && $portal->client_id === null) {
            $portal->update([
                'client_id' => $acme->getKey(),
                'hourly_rate_cents' => 13500,
            ]);
        }

        $api = Project::query()->where('key', 'API')->first();

        if ($api !== null && $api->client_id === null) {
            // No project-specific rate: entries bill at Globex's default rate.
            $api->update(['client_id' => $globex->getKey()]);
        }
    }

    /**
     * Seed a few completed billable entries so the invoicing overview has
     * unbilled estimates to work with right after `migrate:fresh --seed`.
     */
    private function seedUnbilledTimeEntries(): void
    {
        if (TimeEntry::query()->unbilled()->exists()) {
            return;
        }

        $portal = Project::query()->where('key', 'PORT')->first();
        $api = Project::query()->where('key', 'API')->first();
        $firstUser = User::query()->orderBy('id')->first();
        $secondUser = User::query()->orderBy('id')->skip(1)->first();

        if ($portal === null || $api === null || $firstUser === null || $secondUser === null) {
            return;
        }

        $entries = [
            [
                'project_id' => $portal->getKey(),
                'user_id' => $firstUser->getKey(),
                'description' => 'Portal redesign kickoff',
                'duration_seconds' => 11700,
                'days_ago' => 2,
            ],
            [
                'project_id' => $portal->getKey(),
                'user_id' => $secondUser->getKey(),
                'description' => 'Checkout flow QA pass',
                'duration_seconds' => 7200,
                'days_ago' => 1,
            ],
            [
                'project_id' => $api->getKey(),
                'user_id' => $firstUser->getKey(),
                'description' => 'Rate limiting spike',
                'duration_seconds' => 16200,
                'days_ago' => 3,
            ],
        ];

        foreach ($entries as $entry) {
            $startedAt = now()->subDays($entry['days_ago'])->setTime(10, 0);

            TimeEntry::firstOrCreate(
                ['description' => $entry['description']],
                [
                    'user_id' => $entry['user_id'],
                    'project_id' => $entry['project_id'],
                    'task_id' => null,
                    'started_at' => $startedAt,
                    'ended_at' => (clone $startedAt)->modify("+{$entry['duration_seconds']} seconds"),
                    'duration_seconds' => $entry['duration_seconds'],
                    'is_billable' => true,
                ]
            );
        }
    }
}
