<?php

declare(strict_types=1);

namespace App\Actions\TimeTracking;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Carbon;

final class CreateManualTimeEntryAction
{
    /**
     * Create a manually logged, completed time entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, Project $project, array $data): TimeEntry
    {
        $startedAt = Carbon::parse((string) $data['started_at']);
        $durationSeconds = (int) $data['duration_seconds'];

        return TimeEntry::query()->create([
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
            'task_id' => $data['task_id'] ?? null,
            'description' => $data['description'] ?? null,
            'started_at' => $startedAt,
            'ended_at' => $startedAt->copy()->addSeconds($durationSeconds),
            'duration_seconds' => $durationSeconds,
            'is_billable' => filter_var($data['is_billable'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ]);
    }
}
