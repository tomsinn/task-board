<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TaskSubtaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $task_id
 * @property string $title
 * @property bool $is_completed
 * @property int $position
 * @property-read int $id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property-read Task $task
 */
#[Fillable(['task_id', 'title', 'is_completed', 'position'])]
class TaskSubtask extends Model
{
    /** @use HasFactory<TaskSubtaskFactory> */
    use HasFactory;

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (TaskSubtask $subtask): void {
            /** @var int|null $position */
            $position = $subtask->getAttribute('position');

            if ($position === null) {
                $nextPosition = (int) static::where('task_id', $subtask->task_id)
                    ->max('position') + 1;

                if ($nextPosition < 1) {
                    $nextPosition = 1;
                }

                $subtask->position = $nextPosition;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * The task that the subtask belongs to.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
