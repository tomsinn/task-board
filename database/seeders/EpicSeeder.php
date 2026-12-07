<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Epic;
use App\Models\Project;
use Illuminate\Database\Seeder;

class EpicSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $epics = [
            'PORT' => [
                'Self-Service Onboarding',
                'Account Settings & Billing',
                'Notifications & Email',
            ],
            'API' => [
                'Public API v2',
                'Rate Limiting & Throttling',
                'Observability & Monitoring',
            ],
            'MOB' => [
                'Offline Mode',
                'Push Notifications',
                'Mobile App Redesign',
            ],
        ];

        foreach ($epics as $projectKey => $epicNames) {
            $project = Project::query()->where('key', $projectKey)->firstOrFail();

            foreach ($epicNames as $epicName) {
                Epic::firstOrCreate([
                    'project_id' => $project->id,
                    'name' => $epicName,
                ]);
            }
        }
    }
}
