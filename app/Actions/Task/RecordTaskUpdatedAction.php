<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Actions\Task\Concerns\FormatsTaskActivity;
use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\Epic;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

final class RecordTaskUpdatedAction
{
    use FormatsTaskActivity;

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
     * Record tracked field changes on the task, resolving human-readable
     * labels so history stays readable even if related records are deleted.
     *
     * @param  array<string, mixed>  $originalAttributes
     */
    public function execute(Task $task, array $originalAttributes, ?int $actorId = null): void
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
            'sprint_id' => $this->relatedName(Sprint::class, $value),
            'assignee_id' => $this->relatedName(User::class, $value),
            'epic_id' => $this->relatedName(Epic::class, $value),
            default => $value !== null ? (string) $value : null,
        };
    }

    /**
     * Resolve the name of a related record by id, returning null when the
     * record was deleted or no id was stored.
     *
     * @param  class-string<Model>  $modelClass
     */
    private function relatedName(string $modelClass, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $model = $modelClass::find((int) $value);

        if ($model === null) {
            return null;
        }

        return (string) $model->getAttribute('name');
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
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }
}
