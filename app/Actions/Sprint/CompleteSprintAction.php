<?php

declare(strict_types=1);

namespace App\Actions\Sprint;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class CompleteSprintAction
{
    /**
     * Complete the sprint, rolling unfinished tasks over to the target sprint or the backlog.
     *
     * @param  int|null  $targetSprintId  Planning sprint of the project, or null to move tasks to the backlog.
     *
     * @throws ValidationException|Throwable
     */
    public function execute(Project $project, Sprint $sprint, ?int $targetSprintId): void
    {
        DB::transaction(function () use ($project, $sprint, $targetSprintId): void {
            if ($targetSprintId !== null) {
                $targetSprint = $project->sprints()
                    ->whereKey($targetSprintId)
                    ->where('status', SprintStatus::Planning)
                    ->first();

                if ($targetSprint === null) {
                    throw ValidationException::withMessages([
                        'target_sprint_id' => 'The selected target sprint is not a planning sprint of this project.',
                    ]);
                }
            }

            $sprint->update(['status' => SprintStatus::Completed]);

            $project->tasks()
                ->where('sprint_id', $sprint->getKey())
                ->whereHas('boardColumn', fn (Builder $query): Builder => $query->where('is_completed', false))
                ->update(['sprint_id' => $targetSprintId]);
        });
    }
}
