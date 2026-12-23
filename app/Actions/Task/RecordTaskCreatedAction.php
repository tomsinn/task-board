<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Actions\Task\Concerns\FormatsTaskActivity;
use App\Models\Task;
use App\Models\TaskActivity;

final class RecordTaskCreatedAction
{
    use FormatsTaskActivity;

    /**
     * Record that the task was created.
     */
    public function execute(Task $task, ?int $actorId = null): void
    {
        $actorId = $this->resolveActorId($actorId);

        if ($actorId === null) {
            return;
        }

        TaskActivity::query()->create([
            'task_id' => $task->getKey(),
            'user_id' => $actorId,
            'action' => 'created',
            'changes' => null,
        ]);
    }
}
