<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Enums\SprintStatus;
use App\Http\Resources\BoardColumnResource;
use App\Http\Resources\TaskResource;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class BuildBacklogPropsAction
{
    /**
     * Build the Inertia page props for the backlog view.
     *
     * @param  Collection<int, Project>  $visibleProjects
     * @return array{
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     currentProject: array{id: int, name: string, key: string}|null,
     *     activeSprint: array<string, mixed>|null,
     *     planningSprints: array<int, array<string, mixed>>,
     *     backlogTasks: array<int, array<string, mixed>>,
     *     columns: array<int, array<string, mixed>>,
     *     epics: array<int, array{id: int, name: string}>,
     *     members: array<int, array{id: int, name: string}>,
     *     canEdit: bool,
     *     can: array{
     *         createSprint: bool,
     *         manageSprints: bool,
     *     },
     * }
     */
    public function execute(User $user, Collection $visibleProjects, ?Project $project): array
    {
        $projectsList = $this->projectOptions($visibleProjects);

        if ($project === null) {
            return $this->noProjectProps($projectsList);
        }

        $project->loadMissing([
            'boardColumns.tasks.assignee',
            'boardColumns.tasks.reporter',
            'boardColumns.tasks.epic',
            'boardColumns.tasks.team',
            'epics',
            'teams.users',
            'activeSprint.tasks.assignee',
            'activeSprint.tasks.epic',
            'activeSprint.tasks.team',
            'activeSprint.tasks.reporter',
            'sprints.tasks.assignee',
            'sprints.tasks.epic',
            'sprints.tasks.team',
            'sprints.tasks.reporter',
        ]);

        return [
            'projects' => $projectsList,
            'currentProject' => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
            ],
            'activeSprint' => $project->activeSprint !== null
                ? $this->serializeSprint($project->activeSprint)
                : null,
            'planningSprints' => $this->planningSprints($project),
            'backlogTasks' => $this->backlogTasks($project),
            'columns' => BoardColumnResource::collection($project->boardColumns)->resolve(),
            'epics' => $this->epicOptions($project),
            'members' => $this->extractMembers($project),
            ...$this->permissions($user, $project),
        ];
    }

    /**
     * Build the empty backlog props returned when no project is selected.
     *
     * @param  array<int, array{id: int, name: string, key: string}>  $projectsList
     * @return array{
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     currentProject: null,
     *     activeSprint: null,
     *     planningSprints: array<int, array<string, mixed>>,
     *     backlogTasks: array<int, array<string, mixed>>,
     *     columns: array<int, array<string, mixed>>,
     *     epics: array<int, array{id: int, name: string}>,
     *     members: array<int, array{id: int, name: string}>,
     *     canEdit: bool,
     *     can: array{
     *         createSprint: bool,
     *         manageSprints: bool,
     *     },
     * }
     */
    private function noProjectProps(array $projectsList): array
    {
        return [
            'projects' => $projectsList,
            'currentProject' => null,
            'activeSprint' => null,
            'planningSprints' => [],
            'backlogTasks' => [],
            'columns' => [],
            'epics' => [],
            'members' => [],
            'canEdit' => false,
            'can' => [
                'createSprint' => false,
                'manageSprints' => false,
            ],
        ];
    }

    /**
     * Map visible projects to switcher options.
     *
     * @param  Collection<int, Project>  $visibleProjects
     * @return array<int, array{id: int, name: string, key: string}>
     */
    private function projectOptions(Collection $visibleProjects): array
    {
        return $visibleProjects
            ->map(fn (Project $item): array => [
                'id' => (int) $item->getKey(),
                'name' => $item->name,
                'key' => $item->key,
            ])
            ->values()
            ->all();
    }

    /**
     * Map the project's epics to filter options.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function epicOptions(Project $project): array
    {
        return $project->epics
            ->map(fn (Epic $epic): array => [
                'id' => (int) $epic->getKey(),
                'name' => $epic->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Serialize the project's planning sprints, including their tasks, for Inertia props.
     *
     * @return array<int, array<string, mixed>>
     */
    private function planningSprints(Project $project): array
    {
        return $project->sprints
            ->filter(fn (Sprint $sprint): bool => $sprint->status === SprintStatus::Planning)
            ->values()
            ->map(fn (Sprint $sprint): array => $this->serializeSprint($sprint))
            ->all();
    }

    /**
     * Serialize backlog tasks: tasks without a sprint and not in a completed column, ordered by position.
     *
     * @return array<int, array<string, mixed>>
     */
    private function backlogTasks(Project $project): array
    {
        return TaskResource::collection(
            $project->tasks()
                ->whereNull('sprint_id')
                ->whereDoesntHave('boardColumn', fn (Builder $query): Builder => $query->where('is_completed', true))
                ->with(['assignee', 'epic', 'team', 'reporter'])
                ->orderBy('position')
                ->get()
        )->resolve();
    }

    /**
     * Resolve the current user's backlog permissions for the project.
     *
     * @return array{
     *     canEdit: bool,
     *     can: array{
     *         createSprint: bool,
     *         manageSprints: bool,
     *     },
     * }
     */
    private function permissions(User $user, Project $project): array
    {
        $canCreateSprint = $user->can('createSprint', $project);
        $canManageSprints = $user->can('manageSprints', $project);

        return [
            'canEdit' => $canCreateSprint || $canManageSprints,
            'can' => [
                'createSprint' => $canCreateSprint,
                'manageSprints' => $canManageSprints,
            ],
        ];
    }

    /**
     * Serialize a sprint, including its tasks, for Inertia props.
     *
     * @return array<string, mixed>
     */
    private function serializeSprint(Sprint $sprint): array
    {
        return [
            'id' => (int) $sprint->getKey(),
            'name' => $sprint->name,
            'goal' => $sprint->goal,
            'status' => $sprint->status->value,
            'starts_at' => $sprint->starts_at?->toDateString(),
            'ends_at' => $sprint->ends_at?->toDateString(),
            'tasks' => TaskResource::collection($sprint->tasks)->resolve(),
        ];
    }

    /**
     * Extract a sorted, unique list of members across all teams assigned to the project.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractMembers(Project $project): array
    {
        return $project->teams
            ->flatMap(fn (Team $team): Collection => $team->users)
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->map(fn (User $member): array => [
                'id' => (int) $member->getKey(),
                'name' => $member->name,
            ])
            ->all();
    }
}
