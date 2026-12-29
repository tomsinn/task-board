<?php

declare(strict_types=1);

namespace App\Actions\Wiki;

use App\Http\Resources\WikiPageResource;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Database\Eloquent\Collection;

final class BuildWikiPropsAction
{
    /**
     * Build the Inertia page props for the wiki knowledge base.
     *
     * @return array{
     *     teams: array<int, array{id: int, name: string}>,
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     activeTeamId: int|null,
     *     activeProjectId: int|null,
     *     tree: array<int, array<string, mixed>>,
     *     activePage: array<string, mixed>|null,
     * }
     */
    public function execute(
        User $user,
        ?int $teamId = null,
        ?int $projectId = null,
        ?string $pageParam = null,
    ): array {
        $teams = $this->visibleTeams($user);
        $activeTeam = $this->resolveActiveTeam($teams, $teamId);

        if ($activeTeam === null) {
            return $this->emptyPayload();
        }

        $activeTeamId = (int) $activeTeam->getKey();
        $projects = $this->teamProjectOptions($activeTeam);
        $pages = $this->teamPages($activeTeamId, $user);
        $roots = $this->buildTree($pages);
        $activePage = $this->resolveActivePage($pages, $pageParam);

        if ($activePage !== null) {
            $this->attachChildren($activePage, $pages);
        }

        return [
            'teams' => $this->serializeTeamOptions($teams),
            'projects' => $this->serializeProjectOptions($projects),
            'activeTeamId' => $activeTeamId,
            'activeProjectId' => $this->resolveActiveProjectId($projects, $projectId),
            'tree' => WikiPageResource::collection($roots)->resolve(),
            'activePage' => $activePage !== null ? WikiPageResource::make($activePage)->resolve() : null,
        ];
    }

    /**
     * Build the null-state props returned when the user has no visible team.
     *
     * @return array{
     *     teams: array<int, array{id: int, name: string}>,
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     activeTeamId: null,
     *     activeProjectId: null,
     *     tree: array<int, array<string, mixed>>,
     *     activePage: null,
     * }
     */
    private function emptyPayload(): array
    {
        return [
            'teams' => [],
            'projects' => [],
            'activeTeamId' => null,
            'activeProjectId' => null,
            'tree' => [],
            'activePage' => null,
        ];
    }

    /**
     * Fetch the team's projects as ordered select options.
     *
     * @return Collection<int, Project>
     */
    private function teamProjectOptions(Team $team): Collection
    {
        return $team->projects()
            ->orderBy('name')
            ->get(['projects.id', 'projects.name', 'projects.key']);
    }

    /**
     * Fetch the visible wiki pages for the team, eager-loading their relations.
     *
     * @return Collection<int, WikiPage>
     */
    private function teamPages(int $teamId, User $user): Collection
    {
        return WikiPage::query()
            ->visibleTo($user)
            ->where('team_id', $teamId)
            ->with(['author:id,name', 'updatedBy:id,name', 'project:id,name,key'])
            ->orderBy('position')
            ->orderBy('title')
            ->get();
    }

    /**
     * Build the root page collection with children attached recursively.
     *
     * @param  Collection<int, WikiPage>  $pages
     * @return Collection<int, WikiPage>
     */
    private function buildTree(Collection $pages): Collection
    {
        $roots = $pages->filter(fn (WikiPage $page): bool => $page->parent_id === null)->values();

        foreach ($roots as $root) {
            $this->attachChildren($root, $pages);
        }

        return $roots;
    }

    /**
     * Resolve the requested project id, keeping it only when it belongs
     * to one of the given project options.
     *
     * @param  Collection<int, Project>  $projects
     */
    private function resolveActiveProjectId(Collection $projects, ?int $projectId): ?int
    {
        if ($projectId !== null && $projects->contains(fn (Project $project): bool => (int) $project->getKey() === $projectId)) {
            return $projectId;
        }

        return null;
    }

    /**
     * Serialize the teams as team select options.
     *
     * @param  Collection<int, Team>  $teams
     * @return array<int, array{id: int, name: string}>
     */
    private function serializeTeamOptions(Collection $teams): array
    {
        return $teams
            ->map(fn (Team $team): array => [
                'id' => (int) $team->getKey(),
                'name' => $team->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Serialize the projects as project select options.
     *
     * @param  Collection<int, Project>  $projects
     * @return array<int, array{id: int, name: string, key: string}>
     */
    private function serializeProjectOptions(Collection $projects): array
    {
        return $projects
            ->map(fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
            ])
            ->values()
            ->all();
    }

    /**
     * Get the teams the user may access, ordered by name.
     *
     * @return Collection<int, Team>
     */
    private function visibleTeams(User $user): Collection
    {
        if ($user->hasRole(['admin', 'super-admin'])) {
            return Team::query()->orderBy('name')->get(['teams.id', 'teams.name']);
        }

        return $user->teams()
            ->orderBy('teams.name')
            ->get(['teams.id', 'teams.name']);
    }

    /**
     * Resolve the team to show, falling back to the first visible team.
     *
     * @param  Collection<int, Team>  $teams
     */
    private function resolveActiveTeam(Collection $teams, ?int $teamId): ?Team
    {
        if ($teamId !== null) {
            $team = $teams->first(fn (Team $item): bool => (int) $item->getKey() === $teamId);

            if ($team !== null) {
                return $team;
            }
        }

        return $teams->first();
    }

    /**
     * Resolve the page to display by slug or id, falling back to the first pinned page.
     *
     * @param  Collection<int, WikiPage>  $pages
     */
    private function resolveActivePage(Collection $pages, ?string $pageParam): ?WikiPage
    {
        $param = trim((string) $pageParam);

        if ($param === '') {
            return $this->fallbackActivePage($pages);
        }

        return $pages->first(fn (WikiPage $page): bool => $this->pageMatchesParam($page, $param))
            ?? $this->fallbackActivePage($pages);
    }

    /**
     * Check whether a page matches the requested slug or numeric id param.
     */
    private function pageMatchesParam(WikiPage $page, string $pageParam): bool
    {
        return $page->slug === $pageParam
            || (is_numeric($pageParam) && (int) $page->getKey() === (int) $pageParam);
    }

    /**
     * Fall back to the first pinned page, or the first root page.
     *
     * @param  Collection<int, WikiPage>  $pages
     */
    private function fallbackActivePage(Collection $pages): ?WikiPage
    {
        return $pages->firstWhere('is_pinned', true)
            ?? $pages->first(fn (WikiPage $page): bool => $page->parent_id === null);
    }

    /**
     * Attach the direct children of the given page from the flat page collection.
     *
     * @param  Collection<int, WikiPage>  $pages
     */
    private function attachChildren(WikiPage $page, Collection $pages): void
    {
        $children = $pages
            ->filter(fn (WikiPage $child): bool => $child->parent_id !== null
                && (int) $child->parent_id === (int) $page->getKey())
            ->values();

        $page->setRelation('children', $children);

        foreach ($children as $child) {
            $this->attachChildren($child, $pages);
        }
    }
}
