<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Notifications\TaskCommentedNotification;

final class NotifyTaskCommentedAction
{
    /**
     * Notify the task's assignee and reporter about a new comment,
     * deduplicated by user id and excluding the comment author.
     */
    public function execute(Task $task, TaskComment $comment): void
    {
        $authorId = $comment->user_id;

        $recipients = collect([$task->assignee, $task->reporter])
            ->filter()
            ->unique(fn (User $user): int => (int) $user->getKey())
            ->reject(fn (User $user): bool => (int) $authorId === (int) $user->getKey())
            ->values();

        foreach ($recipients as $recipient) {
            $recipient->notify(new TaskCommentedNotification($task, $comment, $comment->author));
        }
    }
}
