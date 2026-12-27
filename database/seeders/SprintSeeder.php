<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Database\Seeder;

class SprintSeeder extends Seeder
{
    /**
     * Board columns whose unscheduled tasks belong to the completed sprint.
     *
     * @var list<string>
     */
    private const array COMPLETED_COLUMN_NAMES = ['Done'];

    /**
     * Board columns whose unscheduled tasks belong to the active sprint.
     *
     * @var list<string>
     */
    private const array ACTIVE_COLUMN_NAMES = ['In Progress', 'In Review', 'QA Testing'];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ($this->sprintData() as $projectKey => $sprintSpecs) {
            $project = Project::query()->where('key', $projectKey)->first();

            if ($project === null) {
                continue;
            }

            $sprints = [];

            foreach ($sprintSpecs as $spec) {
                $sprint = Sprint::firstOrCreate(
                    ['project_id' => $project->getKey(), 'name' => $spec['name']],
                    [
                        'goal' => $spec['goal'],
                        'status' => $spec['status'],
                        'starts_at' => now()->addDays($spec['starts_in_days'])->toDateString(),
                        'ends_at' => now()->addDays($spec['ends_in_days'])->toDateString(),
                    ],
                );

                $sprints[$spec['status']->value] = $sprint;
            }

            $completed = $sprints[SprintStatus::Completed->value] ?? null;
            $active = $sprints[SprintStatus::Active->value] ?? null;

            if ($completed instanceof Sprint) {
                $this->assignTasksByColumnNames($project, $completed, self::COMPLETED_COLUMN_NAMES);
            }

            if ($active instanceof Sprint) {
                $this->assignTasksByColumnNames($project, $active, self::ACTIVE_COLUMN_NAMES);
            }
        }
    }

    /**
     * Attach the project's unscheduled tasks in the given board columns to a
     * sprint, leaving To Do tasks in the backlog. Per-model updates keep the
     * TaskObserver audit trail in the loop instead of a bulk query update.
     *
     * @param  list<string>  $columnNames
     */
    private function assignTasksByColumnNames(Project $project, Sprint $sprint, array $columnNames): void
    {
        $columnIds = $project->boardColumns()
            ->get(['id', 'name'])
            ->pluck('id', 'name')
            ->only($columnNames)
            ->filter()
            ->values()
            ->all();

        if ($columnIds === []) {
            return;
        }

        Task::query()
            ->where('project_id', $project->getKey())
            ->whereIn('board_column_id', $columnIds)
            ->whereNull('sprint_id')
            ->get()
            ->each(function (Task $task) use ($sprint): void {
                $task->update(['sprint_id' => $sprint->getKey()]);
            });
    }

    /**
     * Realistic sprint plans per project: one completed, one active (each
     * project may only have a single active sprint), and one in planning.
     *
     * @return array<string, list<array{name: string, goal: string, status: SprintStatus, starts_in_days: int, ends_in_days: int}>>
     */
    private function sprintData(): array
    {
        return [
            'PORT' => [
                [
                    'name' => 'Portal Sprint 24',
                    'goal' => 'Close billing defects and lay the groundwork for the onboarding redesign.',
                    'status' => SprintStatus::Completed,
                    'starts_in_days' => -28,
                    'ends_in_days' => -14,
                ],
                [
                    'name' => 'Portal Sprint 25',
                    'goal' => 'Ship email verification and the usage-based billing summary page.',
                    'status' => SprintStatus::Active,
                    'starts_in_days' => -7,
                    'ends_in_days' => 7,
                ],
                [
                    'name' => 'Portal Sprint 26',
                    'goal' => 'Scope the notification center follow-ups and the weekly digest relaunch.',
                    'status' => SprintStatus::Planning,
                    'starts_in_days' => 14,
                    'ends_in_days' => 28,
                ],
            ],
            'API' => [
                [
                    'name' => 'Core API Sprint 12',
                    'goal' => 'Deliver structured JSON request logging and error response conventions.',
                    'status' => SprintStatus::Completed,
                    'starts_in_days' => -28,
                    'ends_in_days' => -14,
                ],
                [
                    'name' => 'Core API Sprint 13',
                    'goal' => 'Stabilize rate limiting and land the API v2 versioning groundwork.',
                    'status' => SprintStatus::Active,
                    'starts_in_days' => -7,
                    'ends_in_days' => 7,
                ],
                [
                    'name' => 'Core API Sprint 14',
                    'goal' => 'Scope cursor pagination, webhook retry QA, and the metrics endpoint rollout.',
                    'status' => SprintStatus::Planning,
                    'starts_in_days' => 14,
                    'ends_in_days' => 28,
                ],
            ],
        ];
    }
}
