<?php

declare(strict_types=1);

namespace App\Actions\Sprint;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Validation\ValidationException;

final class AssignTaskSprintAction
{
    /**
     * Assign the task to the sprint, or move it to the backlog when the sprint is null.
     *
     * @throws ValidationException
     */
    public function execute(Project $project, Task $task, ?Sprint $sprint): void
    {
        if ($sprint !== null && $sprint->project_id !== (int) $project->getKey()) {
            throw ValidationException::withMessages([
                'sprint_id' => 'The selected sprint does not belong to this project.',
            ]);
        }

        $task->update(['sprint_id' => $sprint?->getKey()]);
    }
}
