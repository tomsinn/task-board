<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property int $project_id
 * @property int|null $task_id
 * @property string|null $description
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property int $duration_seconds
 * @property bool $is_billable
 * @property int|null $invoice_id
 * @property-read int $id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property-read User $user
 * @property-read Project $project
 * @property-read Task|null $task
 * @property-read Invoice|null $invoice
 */
#[Fillable(['user_id', 'project_id', 'task_id', 'description', 'started_at', 'ended_at', 'duration_seconds', 'is_billable', 'invoice_id'])]
class TimeEntry extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_seconds' => 'integer',
            'is_billable' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include entries with a running timer.
     *
     * @param  Builder<TimeEntry>  $query
     * @return Builder<TimeEntry>
     */
    #[Scope]
    protected function running(Builder $query): Builder
    {
        return $query->whereNull('ended_at');
    }

    /**
     * Scope a query to only include completed billable entries that have not been invoiced yet.
     *
     * @param  Builder<TimeEntry>  $query
     * @return Builder<TimeEntry>
     */
    #[Scope]
    protected function unbilled(Builder $query): Builder
    {
        return $query
            ->where('is_billable', true)
            ->whereNotNull('ended_at')
            ->whereNull('invoice_id');
    }

    /**
     * Determine whether the timer for this entry is still running.
     */
    public function isRunning(): bool
    {
        return $this->ended_at === null;
    }

    /**
     * The user who tracked the time.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The project the time was tracked against.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The task the time was tracked against, if any.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * The invoice the entry was billed on, if any.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
