<?php

declare(strict_types=1);

namespace App\Actions\TimeTracking;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

final class StartTimerAction
{
    public function __construct(private readonly StopTimerAction $stopTimer) {}

    /**
     * Stop any timer currently running for the user, then start a new running entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, Project $project, array $data): TimeEntry
    {
        foreach (TimeEntry::query()->running()->where('user_id', $user->getKey())->get() as $runningEntry) {
            $this->stopTimer->execute($runningEntry);
        }

        return TimeEntry::query()->create([
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
            'task_id' => $data['task_id'] ?? null,
            'description' => $data['description'] ?? null,
            'started_at' => now(),
            'ended_at' => null,
            'duration_seconds' => 0,
            'is_billable' => filter_var($data['is_billable'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ]);
    }
}
