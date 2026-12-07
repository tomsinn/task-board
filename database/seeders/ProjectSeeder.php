<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $projects = [
            [
                'name' => 'Customer Portal',
                'key' => 'PORT',
                'teams' => ['Platform Engineering', 'Product Design'],
            ],
            [
                'name' => 'Core API',
                'key' => 'API',
                'teams' => ['Platform Engineering', 'Growth & Analytics'],
            ],
            [
                'name' => 'Mobile App',
                'key' => 'MOB',
                'teams' => ['Product Design', 'Growth & Analytics'],
            ],
        ];

        foreach ($projects as $projectData) {
            // The default board columns (To Do, In Progress, In Review, Done)
            // are created automatically by the Project::created() hook.
            $project = Project::firstOrCreate(
                ['key' => $projectData['key']],
                ['name' => $projectData['name']]
            );

            $project->teams()->syncWithoutDetaching(
                Team::query()->whereIn('name', $projectData['teams'])->pluck('id')
            );
        }

        $this->customizeCoreApiBoard();
    }

    /**
     * Showcase a per-project workflow on the Core API board: a WIP limit on
     * In Progress and a dedicated QA Testing column before Done.
     */
    private function customizeCoreApiBoard(): void
    {
        $project = Project::query()->where('key', 'API')->firstOrFail();

        $project->boardColumns()
            ->where('name', 'In Progress')
            ->update(['wip_limit' => 3]);

        // Make room for the QA Testing column before Done.
        $project->boardColumns()
            ->where('name', 'Done')
            ->update(['position' => 5]);

        BoardColumn::firstOrCreate(
            ['project_id' => $project->id, 'name' => 'QA Testing'],
            ['position' => 4, 'color' => 'info', 'is_completed' => false]
        );
    }
}
