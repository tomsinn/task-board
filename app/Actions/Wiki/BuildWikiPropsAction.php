<?php

declare(strict_types=1);

namespace App\Actions\Wiki;

use App\Http\Resources\WikiPageResource;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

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
        Request $request,
        User $user,
        ?int $teamId = null,
        ?int $projectId = null,
        ?string $pageParam = null,
    ): array {
        $teams = $this->visibleTeams($user);
        $activeTeam = $this->resolveActiveTeam($teams, $teamId);

        if ($activeTeam === null) {
            return [
                'teams' => [],
                'projects' => [],
                'activeTeamId' => null,
                'activeProjectId' => null,
                'tree' => [],
                'activePage' => null,
            ];
        }

        $activeTeamId = (int) $activeTeam->getKey();

        $projects = $activeTeam->projects()
            ->orderBy('name')
            ->get(['projects.id', 'projects.name', 'projects.key']);

        $pages = WikiPage::query()
            ->visibleTo($user)
            ->where('team_id', $activeTeamId)
            ->with(['author:id,name', 'updatedBy:id,name', 'project:id,name,key'])
            ->orderBy('position')
            ->orderBy('title')
            ->get();

        $roots = $pages->filter(fn (WikiPage $page): bool => $page->parent_id === null)->values();

        foreach ($roots as $root) {
            $this->attachChildren($root, $pages);
        }

        $activePage = $this->resolveActivePage($pages, $pageParam);

        if ($activePage !== null) {
            $this->attachChildren($activePage, $pages);
        }

        $activeProjectId = $projectId !== null && $projects->contains(fn (Project $project): bool => (int) $project->getKey() === $projectId)
            ? $projectId
            : null;

        return [
            'teams' => $teams
                ->map(fn (Team $team): array => [
                    'id' => (int) $team->getKey(),
                    'name' => $team->name,
                ])
                ->values()
                ->all(),
            'projects' => $projects
                ->map(fn (Project $project): array => [
                    'id' => (int) $project->getKey(),
                    'name' => $project->name,
                    'key' => $project->key,
                ])
                ->values()
                ->all(),
            'activeTeamId' => $activeTeamId,
            'activeProjectId' => $activeProjectId,
            'tree' => WikiPageResource::collection($roots)->resolve($request),
            'activePage' => $activePage !== null ? WikiPageResource::make($activePage)->resolve($request) : null,
        ];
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
        if ($pageParam !== null && $pageParam !== '') {
            $matched = $pages->first(fn (WikiPage $page): bool => $page->slug === $pageParam
                || (is_numeric($pageParam) && (int) $page->getKey() === (int) $pageParam));

            if ($matched !== null) {
                return $matched;
            }
        }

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
