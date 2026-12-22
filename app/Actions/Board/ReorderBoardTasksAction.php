<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Actions\Task\RecordTaskColumnMovedAction;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ReorderBoardTasksAction
{
    public function __construct(private readonly RecordTaskColumnMovedAction $recordTaskColumnMoved) {}

    /**
     * Move a task into a target column at a specific position (or at the end if null)
     * and re-sequence affected columns.
     */
    public function execute(Project $project, Task $task, int $targetColumnId, ?int $position = null): void
    {
        $sourceColumnId = $task->board_column_id !== null ? (int) $task->board_column_id : null;

        DB::transaction(function () use ($project, $task, $sourceColumnId, $targetColumnId, $position): void {
            $targetIds = $this->columnTaskIds($project, $targetColumnId, (int) $task->getKey());

            $insertAt = $this->resolveInsertIndex($position, count($targetIds));

            array_splice($targetIds, $insertAt, 0, [(int) $task->getKey()]);

            $this->applyPositions($project, $targetIds, $targetColumnId);

            if ($sourceColumnId !== null && $sourceColumnId !== $targetColumnId) {
                $this->recordTaskColumnMoved->execute($task, $sourceColumnId, $targetColumnId);

                $this->applyPositions($project, $this->columnTaskIds($project, $sourceColumnId));
            }
        });
    }

    /**
     * Fetch the ordered task IDs within a column, optionally excluding one task.
     *
     * @return array<int, int>
     */
    private function columnTaskIds(Project $project, int $columnId, ?int $excludeTaskId = null): array
    {
        return $project->tasks()
            ->where('board_column_id', $columnId)
            ->when($excludeTaskId !== null, fn (Builder $query): Builder => $query->whereKeyNot($excludeTaskId))
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    /**
     * Resolve the 0-based index at which to splice the moved task into the target column's ordered IDs.
     */
    private function resolveInsertIndex(?int $position, int $taskCount): int
    {
        if ($position === null) {
            return $taskCount;
        }

        return min(max($position - 1, 0), $taskCount);
    }

    /**
     * Re-sequence 1-based positions for an ordered list of task IDs, optionally moving them into a column.
     *
     * @param  array<int, int>  $taskIds
     */
    private function applyPositions(Project $project, array $taskIds, ?int $columnId = null): void
    {
        foreach ($taskIds as $index => $taskId) {
            $attributes = ['position' => $index + 1];

            if ($columnId !== null) {
                $attributes['board_column_id'] = $columnId;
            }

            $project->tasks()
                ->whereKey($taskId)
                ->update($attributes);
        }
    }
}
