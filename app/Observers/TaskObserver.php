<?php

declare(strict_types=1);

namespace App\Observers;

use App\Actions\Task\RecordTaskCreatedAction;
use App\Actions\Task\RecordTaskUpdatedAction;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Support\Facades\Auth;

final class TaskObserver
{
    public function __construct(
        private readonly RecordTaskCreatedAction $recordTaskCreated,
        private readonly RecordTaskUpdatedAction $recordTaskUpdated,
    ) {}

    /**
     * Record the creation of a task in its audit trail.
     */
    public function created(Task $task): void
    {
        $this->recordTaskCreated->execute($task);
        $this->notifyAssignedUser($task);
    }

    /**
     * Record tracked field changes on a task in its audit trail.
     */
    public function updated(Task $task): void
    {
        $this->recordTaskUpdated->execute($task, $task->getOriginal());

        if ($task->wasChanged('assignee_id')) {
            $this->notifyAssignedUser($task);
        }
    }

    /**
     * Notify the assigned user about a task assignment, skipping unassigned
     * tasks and self-assignments made by the acting user.
     */
    private function notifyAssignedUser(Task $task): void
    {
        $assigneeId = $task->assignee_id;

        if ($assigneeId === null) {
            return;
        }

        $actor = Auth::user();

        if ($actor !== null && $actor->getKey() === (int) $assigneeId) {
            return;
        }

        $assignee = User::find((int) $assigneeId);

        if ($assignee === null) {
            return;
        }

        $assignee->notify(new TaskAssignedNotification($task, $actor));
    }
}
