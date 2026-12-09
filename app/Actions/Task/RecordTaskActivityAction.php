<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\BoardColumn;
use App\Models\Epic;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

final class RecordTaskActivityAction
{
    /**
     * Task attributes tracked in the audit trail. Position-only changes are
     * deliberately ignored to keep the history free of reordering noise.
     */
    private const array TRACKED_FIELDS = [
        'title',
        'priority',
        'type',
        'due_date',
        'board_column_id',
        'sprint_id',
        'assignee_id',
        'epic_id',
    ];

    /**
     * Record that the task was created.
     */
    public function recordCreated(Task $task, ?int $actorId = null): void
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

    /**
     * Record tracked field changes on the task, resolving human-readable
     * labels so history stays readable even if related records are deleted.
     *
     * @param  array<string, mixed>  $originalAttributes
     */
    public function recordUpdated(Task $task, array $originalAttributes, ?int $actorId = null): void
    {
        $actorId = $this->resolveActorId($actorId);

        if ($actorId === null) {
            return;
        }

        $changes = [];

        foreach (self::TRACKED_FIELDS as $field) {
            $original = $originalAttributes[$field] ?? null;
            $current = $task->getAttribute($field);

            if (! $this->fieldChanged($field, $original, $current)) {
                continue;
            }

            $changes[] = [
                'field' => $field,
                'from' => $this->resolveLabel($field, $original),
                'to' => $this->resolveLabel($field, $current),
            ];
        }

        if ($changes === []) {
            return;
        }

        TaskActivity::query()->create([
            'task_id' => $task->getKey(),
            'user_id' => $actorId,
            'action' => 'updated',
            'changes' => $changes,
        ]);
    }

    /**
     * Record a cross-column board move performed through bulk updates that
     * bypass Eloquent model events.
     */
    public function recordColumnMoved(Task $task, ?int $fromColumnId, int $toColumnId, ?int $actorId = null): void
    {
        $actorId = $this->resolveActorId($actorId);

        if ($actorId === null) {
            return;
        }

        TaskActivity::query()->create([
            'task_id' => $task->getKey(),
            'user_id' => $actorId,
            'action' => 'column_moved',
            'changes' => [[
                'field' => 'board_column_id',
                'from' => $this->columnName($fromColumnId),
                'to' => $this->columnName($toColumnId),
            ]],
        ]);
    }

    /**
     * Resolve the acting user id, falling back to the authenticated user.
     */
    private function resolveActorId(?int $actorId): ?int
    {
        if ($actorId !== null) {
            return $actorId;
        }

        return Auth::check() ? (int) Auth::id() : null;
    }

    /**
     * Determine whether a tracked field actually changed, comparing on
     * normalized values (enum labels, date strings) instead of raw types.
     */
    private function fieldChanged(string $field, mixed $original, mixed $current): bool
    {
        return match ($field) {
            'priority' => $this->priorityLabel($original) !== $this->priorityLabel($current),
            'type' => $this->typeLabel($original) !== $this->typeLabel($current),
            'due_date' => $this->dueDateLabel($original) !== $this->dueDateLabel($current),
            default => $original !== $current,
        };
    }

    /**
     * Resolve the human-readable label for a tracked field value.
     */
    private function resolveLabel(string $field, mixed $value): ?string
    {
        return match ($field) {
            'priority' => $this->priorityLabel($value),
            'type' => $this->typeLabel($value),
            'due_date' => $this->dueDateLabel($value),
            'board_column_id' => $this->columnName($value),
            'sprint_id' => $value !== null ? Sprint::find((int) $value)?->name : null,
            'assignee_id' => $value !== null ? User::find((int) $value)?->name : null,
            'epic_id' => $value !== null ? Epic::find((int) $value)?->name : null,
            default => $value !== null ? (string) $value : null,
        };
    }

    private function priorityLabel(mixed $value): ?string
    {
        if ($value instanceof TaskPriority) {
            return $value->label();
        }

        return is_string($value) ? TaskPriority::tryFrom($value)?->label() : null;
    }

    private function typeLabel(mixed $value): ?string
    {
        if ($value instanceof TaskType) {
            return $value->getLabel();
        }

        return is_string($value) ? TaskType::tryFrom($value)?->getLabel() : null;
    }

    private function dueDateLabel(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return is_string($value) ? Carbon::parse($value)->toDateString() : null;
    }

    private function columnName(mixed $value): ?string
    {
        return $value !== null ? BoardColumn::find((int) $value)?->name : null;
    }
}
