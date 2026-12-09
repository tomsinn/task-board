<?php

declare(strict_types=1);

namespace App\Observers;

use App\Actions\Task\RecordTaskActivityAction;
use App\Models\Task;

final class TaskObserver
{
    public function __construct(private readonly RecordTaskActivityAction $recordTaskActivity) {}

    /**
     * Record the creation of a task in its audit trail.
     */
    public function created(Task $task): void
    {
        $this->recordTaskActivity->recordCreated($task);
    }

    /**
     * Record tracked field changes on a task in its audit trail.
     */
    public function updated(Task $task): void
    {
        $this->recordTaskActivity->recordUpdated($task, $task->getOriginal());
    }
}
