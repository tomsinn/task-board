<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TaskCommentedNotification extends Notification
{
    public function __construct(private readonly Task $task, private readonly TaskComment $comment, private readonly ?User $actor = null) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{
     *     kind: 'task_commented',
     *     task_id: int,
     *     task_key: string,
     *     task_title: string,
     *     project_id: int,
     *     project_name: string,
     *     actor_name: string,
     *     comment_excerpt: string,
     *     message: string,
     * }
     */
    public function toArray(object $notifiable): array
    {
        $task = $this->task;
        $actor = $this->actor;
        $actorName = $actor === null ? 'Someone' : (string) $actor->name;
        $taskKey = (string) ($task->key ?? '');
        $excerpt = (string) Str::limit((string) ($this->comment->body ?? ''), 80);

        return [
            'kind' => 'task_commented',
            'task_id' => (int) $task->getKey(),
            'task_key' => $taskKey,
            'task_title' => (string) ($task->title ?? ''),
            'project_id' => (int) $task->project_id,
            'project_name' => (string) $task->project->name,
            'actor_name' => $actorName,
            'comment_excerpt' => $excerpt,
            'message' => sprintf('%s commented on %s', $actorName, $taskKey),
        ];
    }
}
