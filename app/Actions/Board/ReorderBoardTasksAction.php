<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Actions\Task\RecordTaskActivityAction;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

final class ReorderBoardTasksAction
{
    public function __construct(private readonly RecordTaskActivityAction $recordTaskActivity) {}

    /**
     * Move a task into a target column at a specific position (or at the end if null)
     * and re-sequence affected columns.
     */
    public function execute(Project $project, Task $task, int $targetColumnId, ?int $position = null): void
    {
        $sourceColumnId = $task->board_column_id !== null ? (int) $task->board_column_id : null;

        DB::transaction(function () use ($project, $task, $sourceColumnId, $targetColumnId, $position): void {
            $targetIds = $project->tasks()
                ->where('board_column_id', $targetColumnId)
                ->whereKeyNot($task->getKey())
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $insertAt = $position !== null
                ? min(max($position - 1, 0), count($targetIds))
                : count($targetIds);

            array_splice($targetIds, $insertAt, 0, [(int) $task->getKey()]);

            foreach ($targetIds as $index => $taskId) {
                $project->tasks()
                    ->whereKey($taskId)
                    ->update([
                        'board_column_id' => $targetColumnId,
                        'position' => $index + 1,
                    ]);
            }

            if ($sourceColumnId !== null && $sourceColumnId !== $targetColumnId) {
                $this->recordTaskActivity->recordColumnMoved($task, $sourceColumnId, $targetColumnId);

                $this->resequenceColumn($project, $sourceColumnId);
            }
        });
    }

    /**
     * Re-sequence task positions within a single column.
     */
    public function resequenceColumn(Project $project, int $columnId): void
    {
        $taskIds = $project->tasks()
            ->where('board_column_id', $columnId)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id');

        foreach ($taskIds as $index => $taskId) {
            $project->tasks()
                ->whereKey($taskId)
                ->update(['position' => $index + 1]);
        }
    }
}
