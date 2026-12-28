<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Epic;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskComment;
use App\Models\TaskSubtask;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->getKey(),
            'key' => $this->key,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type->value,
            'priority' => $this->priority->value,
            'due_date' => $this->due_date?->format('Y-m-d'),
            'position' => (int) $this->position,
            'board_column_id' => $this->nullableId($this->board_column_id),
            'sprint_id' => $this->nullableId($this->sprint_id),
            'epic_id' => $this->nullableId($this->epic_id),
            'team_id' => $this->nullableId($this->team_id),
            'project_id' => (int) $this->project_id,
            'assignee_id' => $this->nullableId($this->assignee_id),
            'reporter' => $this->reference($this->reporter),
            'epic' => $this->reference($this->epic),
            'team' => $this->reference($this->team),
            'assignee' => $this->reference($this->assignee),
            'comments' => $this->commentPayload(),
            'subtasks' => $this->subtaskPayload(),
            'activities' => $this->activityPayload(),
            'logged_seconds' => $this->loggedSeconds(),
            'time_entries' => $this->timeEntryPayload($request),
        ];
    }

    /**
     * Cast a nullable foreign key to int, preserving null.
     */
    private function nullableId(mixed $id): ?int
    {
        return $id !== null ? (int) $id : null;
    }

    /**
     * Summarize a related model as an id/name pair, preserving null.
     *
     * @return array{id: int, name: string}|null
     */
    private function reference(User|Team|Epic|null $model): ?array
    {
        return $model !== null ? [
            'id' => (int) $model->getKey(),
            'name' => $model->name,
        ] : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function commentPayload(): array
    {
        return $this->relationLoaded('comments')
            ? $this->comments
                ->map(fn (TaskComment $comment): array => [
                    'id' => (int) $comment->getKey(),
                    'body' => $comment->body,
                    'created_at' => $comment->created_at->toIso8601String(),
                    'author' => $this->reference($comment->author),
                ])
                ->values()
                ->all()
            : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function subtaskPayload(): array
    {
        return $this->relationLoaded('subtasks')
            ? $this->subtasks
                ->map(fn (TaskSubtask $subtask): array => [
                    'id' => (int) $subtask->getKey(),
                    'title' => $subtask->title,
                    'is_completed' => (bool) $subtask->is_completed,
                    'position' => (int) $subtask->position,
                ])
                ->values()
                ->all()
            : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activityPayload(): array
    {
        return $this->relationLoaded('activities')
            ? $this->activities
                ->map(fn (TaskActivity $activity): array => [
                    'id' => (int) $activity->getKey(),
                    'action' => $activity->action,
                    'changes' => $activity->changes,
                    'created_at' => $activity->created_at->toIso8601String(),
                    'actor' => $this->reference($activity->actor),
                ])
                ->values()
                ->all()
            : [];
    }

    /**
     * Sum the duration of all finished time entries, in seconds.
     */
    private function loggedSeconds(): int
    {
        return $this->relationLoaded('timeEntries')
            ? (int) $this->timeEntries
                ->reject(fn (TimeEntry $entry): bool => $entry->isRunning())
                ->sum('duration_seconds')
            : 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function timeEntryPayload(Request $request): array
    {
        return $this->relationLoaded('timeEntries')
            ? TimeEntryResource::collection($this->timeEntries)->resolve($request)
            : [];
    }
}
