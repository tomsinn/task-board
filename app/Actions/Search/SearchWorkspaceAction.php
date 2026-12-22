<?php

declare(strict_types=1);

namespace App\Actions\Search;

use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Database\Eloquent\Builder;

final class SearchWorkspaceAction
{
    private const MIN_QUERY_LENGTH = 2;

    private const PROJECT_LIMIT = 5;

    private const EPIC_LIMIT = 5;

    private const TASK_LIMIT = 8;

    private const WIKI_LIMIT = 5;

    /**
     * Search projects, epics, tasks, and wiki pages visible to the given user.
     *
     * Queries shorter than two characters return empty result groups.
     *
     * @return array{
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     epics: array<int, array{id: int, name: string, project_id: int, project_name: string, project_key: string}>,
     *     tasks: array<int, array{id: int, key: string, title: string, type: string, priority: string, project_id: int, project_name: string, project_key: string, column_name: string|null}>,
     *     wiki: array<int, array{id: int, title: string, slug: string, team_id: int, team_name: string, url: string}>,
     * }
     */
    public function execute(User $user, string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < self::MIN_QUERY_LENGTH) {
            return $this->emptyResults();
        }

        $like = '%'.$this->escapeLikeTerm($query).'%';
        $visibleProjectIds = Project::query()->visibleTo($user)->select('id');

        return [
            'projects' => $this->searchProjects($user, $like),
            'epics' => $this->searchEpics($visibleProjectIds, $like),
            'tasks' => $this->searchTasks($visibleProjectIds, $like),
            'wiki' => $this->searchWiki($user, $like),
        ];
    }

    /**
     * Search visible projects by name or key.
     *
     * @return array<int, array{id: int, name: string, key: string}>
     */
    private function searchProjects(User $user, string $like): array
    {
        return Project::query()
            ->visibleTo($user)
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', $like)
                ->orWhere('key', 'like', $like))
            ->orderBy('name')
            ->limit(self::PROJECT_LIMIT)
            ->get(['id', 'name', 'key'])
            ->map(fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
            ])
            ->all();
    }

    /**
     * Search epics by name within the given visible projects.
     *
     * @param  Builder<Project>  $visibleProjectIds
     * @return array<int, array{id: int, name: string, project_id: int, project_name: string, project_key: string}>
     */
    private function searchEpics(Builder $visibleProjectIds, string $like): array
    {
        return Epic::query()
            ->whereIn('project_id', $visibleProjectIds)
            ->where('name', 'like', $like)
            ->with('project:id,name,key')
            ->orderBy('name')
            ->limit(self::EPIC_LIMIT)
            ->get()
            ->map(fn (Epic $epic): array => [
                'id' => (int) $epic->getKey(),
                'name' => $epic->name,
                'project_id' => (int) $epic->project_id,
                'project_name' => $epic->project->name,
                'project_key' => $epic->project->key,
            ])
            ->all();
    }

    /**
     * Search tasks by key or title within the given visible projects.
     *
     * @param  Builder<Project>  $visibleProjectIds
     * @return array<int, array{id: int, key: string, title: string, type: string, priority: string, project_id: int, project_name: string, project_key: string, column_name: string|null}>
     */
    private function searchTasks(Builder $visibleProjectIds, string $like): array
    {
        return Task::query()
            ->whereIn('project_id', $visibleProjectIds)
            ->where(fn (Builder $query): Builder => $query
                ->where('key', 'like', $like)
                ->orWhere('title', 'like', $like))
            ->with(['project:id,name,key', 'boardColumn:id,name'])
            ->latest('id')
            ->limit(self::TASK_LIMIT)
            ->get()
            ->map(fn (Task $task): array => [
                'id' => (int) $task->getKey(),
                'key' => $task->key,
                'title' => $task->title,
                'type' => $task->type->value,
                'priority' => $task->priority->value,
                'project_id' => (int) $task->project_id,
                'project_name' => $task->project->name,
                'project_key' => $task->project->key,
                'column_name' => $task->boardColumn?->name,
            ])
            ->all();
    }

    /**
     * Search wiki pages by title, slug, or content when the user may view them.
     *
     * @return array<int, array{id: int, title: string, slug: string, team_id: int, team_name: string, url: string}>
     */
    private function searchWiki(User $user, string $like): array
    {
        if (! $this->canViewWiki($user)) {
            return [];
        }

        return WikiPage::query()
            ->visibleTo($user)
            ->where(fn (Builder $query): Builder => $query
                ->where('title', 'like', $like)
                ->orWhere('slug', 'like', $like)
                ->orWhere('content', 'like', $like))
            ->with('team:id,name')
            ->orderBy('title')
            ->limit(self::WIKI_LIMIT)
            ->get()
            ->map(fn (WikiPage $page): array => [
                'id' => (int) $page->getKey(),
                'title' => $page->title,
                'slug' => $page->slug,
                'team_id' => (int) $page->team_id,
                'team_name' => $page->team->name,
                'url' => route('wiki.index', ['team_id' => $page->team_id, 'page' => $page->slug]),
            ])
            ->all();
    }

    /**
     * Determine whether the user may search wiki pages, via the wiki view policy.
     */
    private function canViewWiki(User $user): bool
    {
        return $user->can('viewAny', WikiPage::class);
    }

    /**
     * Empty result groups returned when the query is too short.
     *
     * @return array{
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     epics: array<int, array{id: int, name: string, project_id: int, project_name: string, project_key: string}>,
     *     tasks: array<int, array{id: int, key: string, title: string, type: string, priority: string, project_id: int, project_name: string, project_key: string, column_name: string|null}>,
     *     wiki: array<int, array{id: int, title: string, slug: string, team_id: int, team_name: string, url: string}>,
     * }
     */
    private function emptyResults(): array
    {
        return [
            'projects' => [],
            'epics' => [],
            'tasks' => [],
            'wiki' => [],
        ];
    }

    /**
     * Escape LIKE wildcard characters so user input is matched literally.
     */
    private function escapeLikeTerm(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }
}
