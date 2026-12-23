<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WikiPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $team_id
 * @property int|null $project_id
 * @property int|null $parent_id
 * @property int $author_id
 * @property int|null $updated_by_id
 * @property string $title
 * @property string $slug
 * @property string|null $content
 * @property string|null $icon
 * @property int $position
 * @property bool $is_pinned
 * @property-read int $id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property-read Team $team
 * @property-read Project|null $project
 * @property-read WikiPage|null $parent
 * @property-read Collection<int, WikiPage> $children
 * @property-read User $author
 * @property-read User|null $updatedBy
 */
#[Fillable(['team_id', 'project_id', 'parent_id', 'author_id', 'updated_by_id', 'title', 'slug', 'content', 'icon', 'position', 'is_pinned'])]
class WikiPage extends Model
{
    /** @use HasFactory<WikiPageFactory> */
    use HasFactory;

    /**
     * Scope a query to only include pages visible to the given user.
     *
     * @param  Builder<WikiPage>  $query
     * @return Builder<WikiPage>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole(['admin', 'super-admin'])) {
            return $query;
        }

        return $query->whereIn('team_id', $user->teams()->select('teams.id'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_pinned' => 'boolean',
        ];
    }

    /**
     * The team that owns the wiki page.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * The project the wiki page is linked to, if any.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The parent wiki page, if any.
     *
     * @return BelongsTo<WikiPage, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(WikiPage::class, 'parent_id');
    }

    /**
     * The child wiki pages, ordered by position and title.
     *
     * @return HasMany<WikiPage, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(WikiPage::class, 'parent_id')->orderBy('position')->orderBy('title');
    }

    /**
     * The user who created the wiki page.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * The user who last updated the wiki page, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
