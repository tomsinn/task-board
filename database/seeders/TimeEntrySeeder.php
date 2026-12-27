<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Seeder;

class TimeEntrySeeder extends Seeder
{
    /**
     * Projects to spread the demo time logs across.
     *
     * @var list<string>
     */
    private const PROJECT_KEYS = ['PORT', 'API', 'MOB'];

    /**
     * Number of unbilled entries that makes the demo dataset rich enough; once
     * reached, the seeder becomes a no-op so repeat runs stay idempotent.
     */
    private const UNBILLED_THRESHOLD = 60;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        fake()->seed(2026);

        if (TimeEntry::query()->whereNull('invoice_id')->count() >= self::UNBILLED_THRESHOLD) {
            return;
        }

        /** @var array<string, int> $projectIds */
        $projectIds = Project::query()->whereIn('key', self::PROJECT_KEYS)->pluck('id', 'key')->all();

        if ($projectIds === []) {
            return;
        }

        /** @var array<int, list<int>> $taskIdsByProject */
        $taskIdsByProject = [];

        foreach (Task::query()->whereIn('project_id', array_values($projectIds))->orderBy('id')->get() as $task) {
            $taskIdsByProject[$task->project_id][] = $task->id;
        }

        /** @var list<int> $userIds */
        $userIds = User::query()
            ->whereIn('email', [
                'admin@example.com',
                'editor@example.com',
                'member@example.com',
                'viewer@example.com',
                'alice@example.com',
                'bob@example.com',
                'carol@example.com',
                'david@example.com',
                'emma@example.com',
                'frank@example.com',
            ])
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($userIds === []) {
            return;
        }

        // Two to three completed logs per day across the past 30 days, so the
        // Time Tracking weekly summary and the unbilled picker stay populated.
        foreach (range(0, 29) as $daysAgo) {
            $entriesToday = fake()->numberBetween(2, 3);

            for ($index = 0; $index < $entriesToday; $index++) {
                $this->seedTimeEntry($projectIds, $taskIdsByProject, $userIds, $daysAgo);
            }
        }
    }

    /**
     * Create one completed time log for a random project, optionally linked to
     * an existing task and assigned to an existing workspace member.
     *
     * @param  array<string, int>  $projectIds
     * @param  array<int, list<int>>  $taskIdsByProject
     * @param  list<int>  $userIds
     */
    private function seedTimeEntry(array $projectIds, array $taskIdsByProject, array $userIds, int $daysAgo): void
    {
        $projectKey = fake()->randomElement(self::PROJECT_KEYS);
        $projectId = (int) $projectIds[$projectKey];

        $durationSeconds = fake()->numberBetween(30, 240) * 60;
        $startedAt = now()->subDays($daysAgo)->setTime(fake()->numberBetween(9, 17), fake()->numberBetween(0, 55));

        if ($startedAt->isFuture()) {
            $startedAt = now()->subHours(fake()->numberBetween(1, 8));
        }

        $candidateTaskIds = $taskIdsByProject[$projectId] ?? [];

        TimeEntry::factory()->state([
            'user_id' => fake()->randomElement($userIds),
            'project_id' => $projectId,
            'task_id' => $candidateTaskIds !== [] && fake()->boolean(60) ? fake()->randomElement($candidateTaskIds) : null,
            'description' => fake()->sentence(4),
            'started_at' => $startedAt,
            'ended_at' => $startedAt->copy()->addSeconds($durationSeconds),
            'duration_seconds' => $durationSeconds,
            'is_billable' => fake()->boolean(75),
            'invoice_id' => null,
        ])->create();
    }
}
