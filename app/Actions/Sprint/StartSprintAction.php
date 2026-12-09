<?php

declare(strict_types=1);

namespace App\Actions\Sprint;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Validation\ValidationException;

final class StartSprintAction
{
    /**
     * Mark the sprint as active, rejecting when the project already has an active sprint.
     *
     * @throws ValidationException
     */
    public function execute(Project $project, Sprint $sprint): void
    {
        if ($project->sprints()->where('status', SprintStatus::Active)->exists()) {
            throw ValidationException::withMessages([
                'sprint' => 'This project already has an active sprint.',
            ]);
        }

        $sprint->update([
            'status' => SprintStatus::Active,
            'starts_at' => $sprint->starts_at ?? now(),
        ]);
    }
}
