<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Observers\TaskObserver;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * @property string $key
 * @property int $project_id
 * @property int|null $epic_id
 * @property int|null $team_id
 * @property int|null $assignee_id
 * @property int|null $reporter_id
 * @property int|null $board_column_id
 * @property int|null $sprint_id
 * @property string $title
 * @property string|null $description
 * @property TaskPriority $priority
 * @property TaskType $type
 * @property Carbon|null $due_date
 * @property int $position
 * @property-read int $id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property-read Project $project
 * @property-read BoardColumn|null $boardColumn
 * @property-read Sprint|null $sprint
 * @property-read Epic|null $epic
 * @property-read Team|null $team
 * @property-read User|null $assignee
 * @property-read User|null $reporter
 * @property-read Collection<int, TaskComment> $comments
 * @property-read Collection<int, TaskActivity> $activities
 * @property-read Collection<int, TaskSubtask> $subtasks
 * @property-read Collection<int, TimeEntry> $timeEntries
 */
#[Fillable(['project_id', 'epic_id', 'team_id', 'assignee_id', 'reporter_id', 'board_column_id', 'sprint_id', 'key', 'title', 'description', 'priority', 'type', 'due_date', 'position'])]
#[ObservedBy([TaskObserver::class])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Task $task): void {
            $project = $task->project;

            if (blank($task->key)) {
                $task->key = $project->generateTaskKey();
            }

            if ($task->board_column_id === null) {
                $task->board_column_id = $project->boardColumns()->value('id');
            }

            /** @var int|null $position */
            $position = $task->getAttribute('position');

            if ($position === null && $task->board_column_id !== null) {
                $nextPosition = (int) $project->tasks()
                    ->where('board_column_id', $task->board_column_id)
                    ->max('position') + 1;

                if ($nextPosition < 1) {
                    $nextPosition = 1;
                }

                $task->position = $nextPosition;
            }

            if (blank($task->reporter_id) && Auth::check()) {
                $reporterId = (int) Auth::id();

                if ($reporterId < 1) {
                    $reporterId = 1;
                }

                $task->reporter_id = $reporterId;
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
            'priority' => TaskPriority::class,
            'type' => TaskType::class,
            'due_date' => 'date',
        ];
    }

    /**
     * The project that owns the task.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The board column that the task belongs to.
     *
     * @return BelongsTo<BoardColumn, $this>
     */
    public function boardColumn(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class);
    }

    /**
     * The sprint that the task belongs to, if any.
     *
     * @return BelongsTo<Sprint, $this>
     */
    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    /**
     * The epic that the task belongs to, if any.
     *
     * @return BelongsTo<Epic, $this>
     */
    public function epic(): BelongsTo
    {
        return $this->belongsTo(Epic::class);
    }

    /**
     * The team that the task belongs to, if any.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * The user assigned to the task, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * The user who reported the task, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * The comments that belong to the task, ordered oldest first.
     *
     * @return HasMany<TaskComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->oldest();
    }

    /**
     * The activity entries recorded for the task, newest first.
     *
     * @return HasMany<TaskActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class)->latest('id');
    }

    /**
     * The subtasks (checklist items) that belong to the task, ordered by position.
     *
     * @return HasMany<TaskSubtask, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(TaskSubtask::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The time entries logged against the task, newest first.
     *
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->latest('started_at');
    }
}
