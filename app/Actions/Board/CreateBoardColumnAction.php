<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardColumn;
use App\Models\Project;

final class CreateBoardColumnAction
{
    /**
     * Create a new board column appended at the next position.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function execute(Project $project, array $attributes): BoardColumn
    {
        $position = ((int) $project->boardColumns()->max('position')) + 1;

        return $project->boardColumns()->create([
            'name' => (string) $attributes['name'],
            'color' => (string) $attributes['color'],
            'position' => $position,
            'wip_limit' => isset($attributes['wip_limit'])
                ? (int) $attributes['wip_limit']
                : null,
            'is_completed' => (bool) ($attributes['is_completed'] ?? false),
        ]);
    }
}
