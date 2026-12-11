<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskComment;
use App\Models\TaskSubtask;
use App\Models\TimeEntry;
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
            'board_column_id' => $this->board_column_id !== null ? (int) $this->board_column_id : null,
            'sprint_id' => $this->sprint_id !== null ? (int) $this->sprint_id : null,
            'epic_id' => $this->epic_id !== null ? (int) $this->epic_id : null,
            'team_id' => $this->team_id !== null ? (int) $this->team_id : null,
            'project_id' => (int) $this->project_id,
            'assignee_id' => $this->assignee_id !== null ? (int) $this->assignee_id : null,
            'reporter' => $this->reporter !== null ? [
                'id' => (int) $this->reporter->getKey(),
                'name' => $this->reporter->name,
            ] : null,
            'epic' => $this->epic !== null ? [
                'id' => (int) $this->epic->getKey(),
                'name' => $this->epic->name,
            ] : null,
            'team' => $this->team !== null ? [
                'id' => (int) $this->team->getKey(),
                'name' => $this->team->name,
            ] : null,
            'assignee' => $this->assignee !== null ? [
                'id' => (int) $this->assignee->getKey(),
                'name' => $this->assignee->name,
            ] : null,
            'comments' => $this->relationLoaded('comments')
                ? $this->comments
                    ->map(fn (TaskComment $comment): array => [
                        'id' => (int) $comment->getKey(),
                        'body' => $comment->body,
                        'created_at' => $comment->created_at?->toIso8601String(),
                        'author' => [
                            'id' => (int) $comment->author->getKey(),
                            'name' => $comment->author->name,
                        ],
                    ])
                    ->values()
                    ->all()
                : [],
            'subtasks' => $this->relationLoaded('subtasks')
                ? $this->subtasks
                    ->map(fn (TaskSubtask $subtask): array => [
                        'id' => (int) $subtask->getKey(),
                        'title' => $subtask->title,
                        'is_completed' => (bool) $subtask->is_completed,
                        'position' => (int) $subtask->position,
                    ])
                    ->values()
                    ->all()
                : [],
            'activities' => $this->relationLoaded('activities')
                ? $this->activities
                    ->map(fn (TaskActivity $activity): array => [
                        'id' => (int) $activity->getKey(),
                        'action' => $activity->action,
                        'changes' => $activity->changes,
                        'created_at' => $activity->created_at?->toIso8601String(),
                        'actor' => $activity->actor !== null ? [
                            'id' => (int) $activity->actor->getKey(),
                            'name' => $activity->actor->name,
                        ] : null,
                    ])
                    ->values()
                    ->all()
                : [],
            'logged_seconds' => $this->relationLoaded('timeEntries')
                ? (int) $this->timeEntries
                    ->reject(fn (TimeEntry $entry): bool => $entry->isRunning())
                    ->sum('duration_seconds')
                : 0,
            'time_entries' => $this->relationLoaded('timeEntries')
                ? TimeEntryResource::collection($this->timeEntries)->resolve($request)
                : [],
        ];
    }
}
