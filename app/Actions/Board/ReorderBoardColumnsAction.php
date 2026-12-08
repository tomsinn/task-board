<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ReorderBoardColumnsAction
{
    /**
     * Re-sequence board column positions based on the given ordered IDs.
     *
     * @param  array<int, int|string>  $columnIds
     *
     * @throws Throwable
     */
    public function execute(Project $project, array $columnIds): void
    {
        DB::transaction(function () use ($project, $columnIds): void {
            foreach (array_values($columnIds) as $index => $columnId) {
                $project->boardColumns()
                    ->whereKey($columnId)
                    ->update(['position' => $index + 1]);
            }
        });
    }
}
