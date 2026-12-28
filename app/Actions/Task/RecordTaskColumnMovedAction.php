<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Actions\Task\Concerns\FormatsTaskActivity;
use App\Models\Task;
use App\Models\TaskActivity;

final class RecordTaskColumnMovedAction
{
    use FormatsTaskActivity;

    /**
     * Record a cross-column board move performed through bulk updates that
     * bypass Eloquent model events.
     */
    public function execute(Task $task, ?int $fromColumnId, int $toColumnId, ?int $actorId = null): void
    {
        $actorId = $this->resolveActorId($actorId);

        if ($actorId === null) {
            return;
        }

        TaskActivity::query()->create([
            'task_id' => $task->getKey(),
            'user_id' => $actorId,
            'action' => 'column_moved',
            'changes' => [
                [
                    'field' => 'board_column_id',
                    'from' => $this->columnName($fromColumnId),
                    'to' => $this->columnName($toColumnId),
                ],
            ],
        ]);
    }
}
