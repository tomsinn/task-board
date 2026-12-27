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
     * Primary demo accounts that should each have a full month of clean,
     * sequential time logs when testing `/time-entries`.
     *
     * @var list<string>
     */
    private const DEMO_USER_EMAILS = [
        'super@example.com',
        'admin@example.com',
        'editor@example.com',
        'member@example.com',
    ];

    /**
     * Projects to spread the demo time logs across.
     *
     * @var list<string>
     */
    private const PROJECT_KEYS = ['PORT', 'API', 'MOB'];

    /**
     * Idempotency threshold: 4 demo users x ~22 workdays x ~3 blocks/day ≈ 250+ entries.
     */
    private const UNBILLED_THRESHOLD = 200;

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
            ->whereIn('email', self::DEMO_USER_EMAILS)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($userIds === []) {
            return;
        }

        $now = now();

        foreach ($userIds as $userId) {
            // Cover the last 30 days (29 days ago up through today).
            foreach (range(29, 0) as $daysAgo) {
                $dayStart = $now->copy()->subDays($daysAgo)->setTime(9, 0);

                // Skip weekends on older weeks so the calendar looks realistic,
                // while always populating the last 3 days so recent views stay full.
                if ($daysAgo > 2 && $dayStart->isWeekend()) {
                    continue;
                }

                $cursor = $dayStart->copy();
                $blocksToday = fake()->numberBetween(2, 4);

                for ($block = 0; $block < $blocksToday; $block++) {
                    // 45 to 120 minutes in 15-minute increments for clean timesheets.
                    $durationMinutes = fake()->numberBetween(3, 8) * 15;
                    $durationSeconds = $durationMinutes * 60;
                    $endedAt = $cursor->copy()->addSeconds($durationSeconds);

                    // Never spill past 17:30 or into the future on the current day.
                    if ($endedAt->greaterThan($now) || $endedAt->hour > 17) {
                        break;
                    }

                    $projectKey = fake()->randomElement(self::PROJECT_KEYS);
                    $projectId = (int) $projectIds[$projectKey];
                    $candidateTaskIds = $taskIdsByProject[$projectId] ?? [];

                    TimeEntry::factory()->state([
                        'user_id' => $userId,
                        'project_id' => $projectId,
                        'task_id' => $candidateTaskIds !== [] && fake()->boolean(65)
                            ? fake()->randomElement($candidateTaskIds)
                            : null,
                        'description' => fake()->sentence(4),
                        'started_at' => $cursor->copy(),
                        'ended_at' => $endedAt,
                        'duration_seconds' => $durationSeconds,
                        'is_billable' => fake()->boolean(75),
                        'invoice_id' => null,
                    ])->create();

                    // Advance cursor by duration + a 15–45 minute break between blocks.
                    $breakMinutes = fake()->numberBetween(1, 3) * 15;
                    $cursor = $endedAt->copy()->addMinutes($breakMinutes);
                }
            }
        }
    }
}
