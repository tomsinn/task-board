<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteBoardColumnAction
{
    /**
     * Delete an empty board column and re-sequence the remaining positions.
     *
     * @throws ValidationException
     */
    public function execute(Project $project, BoardColumn $column): void
    {
        if ($column->tasks()->exists()) {
            throw ValidationException::withMessages([
                'column' => 'Cannot delete a column that still contains tasks.',
            ]);
        }

        DB::transaction(function () use ($project, $column): void {
            $column->delete();

            $remainingColumns = $project->boardColumns()
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            foreach ($remainingColumns->values() as $index => $remainingColumn) {
                $remainingColumn->update(['position' => $index + 1]);
            }
        });
    }
}
