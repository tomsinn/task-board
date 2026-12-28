<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SprintStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property string $name
 * @property string $key
 * @property int|null $client_id
 * @property int|null $hourly_rate_cents
 * @property-read int $id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property-read Collection<int, Team> $teams
 * @property-read Client|null $client
 * @property-read Collection<int, BoardColumn> $boardColumns
 * @property-read Collection<int, BoardColumn> $columns
 * @property-read Collection<int, Epic> $epics
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Sprint> $sprints
 * @property-read Sprint|null $activeSprint
 * @property-read Collection<int, TimeEntry> $timeEntries
 * @property-read Collection<int, WikiPage> $wikiPages
 */
#[Fillable(['name', 'key', 'client_id', 'hourly_rate_cents'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hourly_rate_cents' => 'integer',
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            if (filled($project->key)) {
                $project->key = strtoupper($project->key);
            } else {
                $project->key = $project->generateUniqueKey();
            }
        });

        static::created(function (Project $project): void {
            $project->boardColumns()->createMany([
                ['name' => 'To Do', 'color' => 'gray', 'position' => 1],
                ['name' => 'In Progress', 'color' => 'info', 'position' => 2],
                ['name' => 'In Review', 'color' => 'warning', 'position' => 3],
                ['name' => 'Done', 'color' => 'success', 'position' => 4, 'is_completed' => true],
            ]);
        });
    }

    /**
     * Scope a query to only include projects visible to the given user.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return $query;
        }

        return $query->whereHas(
            'teams.users',
            fn (Builder $userQuery): Builder => $userQuery->whereKey($user->getKey()),
        );
    }

    /**
     * The teams that belong to the project.
     *
     * @return BelongsToMany<Team, $this, Pivot>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)->withTimestamps();
    }

    /**
     * Determine whether the given user belongs to any team attached to the project.
     */
    public function hasMember(User $user): bool
    {
        return $this->teams()
            ->whereHas('users', fn (Builder $query): Builder => $query->whereKey($user))
            ->exists();
    }

    /**
     * The client the project is billed to, if any.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * The board columns that belong to the project, ordered by position.
     *
     * @return HasMany<BoardColumn, $this>
     */
    public function boardColumns(): HasMany
    {
        return $this->hasMany(BoardColumn::class)->orderBy('position');
    }

    /**
     * Alias of boardColumns() used by scoped route model binding on the board.columns.* routes.
     *
     * @return HasMany<BoardColumn, $this>
     */
    public function columns(): HasMany
    {
        return $this->boardColumns();
    }

    /**
     * The epics that belong to the project.
     *
     * @return HasMany<Epic, $this>
     */
    public function epics(): HasMany
    {
        return $this->hasMany(Epic::class);
    }

    /**
     * The tasks that belong to the project.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * The sprints that belong to the project.
     *
     * @return HasMany<Sprint, $this>
     */
    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class);
    }

    /**
     * The currently active sprint of the project, if any.
     *
     * @return HasOne<Sprint, $this>
     */
    public function activeSprint(): HasOne
    {
        return $this->hasOne(Sprint::class)->where('status', SprintStatus::Active);
    }

    /**
     * The time entries logged against the project.
     *
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /**
     * The wiki pages scoped to the project.
     *
     * @return HasMany<WikiPage, $this>
     */
    public function wikiPages(): HasMany
    {
        return $this->hasMany(WikiPage::class);
    }

    /**
     * Generate a unique 3-4 character uppercase key from the project name.
     */
    public function generateUniqueKey(): string
    {
        return $this->uniqueKey($this->initialsFromName());
    }

    /**
     * Derive the uppercase letter initials from the project name.
     */
    private function initialsFromName(): string
    {
        $initials = '';

        $words = preg_split('/\s+/', trim($this->name));

        if ($words === false) {
            $words = [];
        }

        foreach ($words as $word) {
            $initials .= strtoupper($word[0]);

            if (strlen($initials) >= 4) {
                break;
            }
        }

        if (strlen($initials) < 3) {
            $letters = strtoupper(preg_replace('/[^a-zA-Z]/', '', $this->name) ?? '');
            $initials = substr($initials.$letters, 0, 4);
        }

        return $initials;
    }

    /**
     * Ensure the given key does not collide with any other project key.
     */
    private function uniqueKey(string $initials): string
    {
        $key = $initials;

        while (static::query()
            ->whereKeyNot($this->getKey() ?? 0)
            ->where('key', $key)
            ->exists()) {
            $key = substr($key, 0, 3).chr(random_int(65, 90));
        }

        return $key;
    }

    /**
     * Generate the next sequential task key for the project, e.g. "PROJ-3".
     */
    public function generateTaskKey(): string
    {
        $lastNumber = (int) $this->tasks()
            ->where('key', 'like', $this->key.'-%')
            ->pluck('key')
            ->map(fn (string $key): int => (int) substr($key, strlen((string) $this->key) + 1))
            ->max();

        return $this->key.'-'.($lastNumber + 1);
    }
}
