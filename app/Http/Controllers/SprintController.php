<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Board\BuildBacklogPropsAction;
use App\Actions\Sprint\AssignTaskSprintAction;
use App\Actions\Sprint\CompleteSprintAction;
use App\Actions\Sprint\StartSprintAction;
use App\Http\Requests\Sprint\AssignTaskSprintRequest;
use App\Http\Requests\Sprint\CompleteSprintRequest;
use App\Http\Requests\Sprint\StoreSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SprintController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the backlog and sprint planning view for the given or first visible project.
     */
    public function index(
        Request $request,
        BuildBacklogPropsAction $buildBacklogProps,
        ?Project $project = null,
    ): Response {
        $user = $request->user();
        $visibleProjects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'key']);

        if ($project !== null && $project->exists) {
            $this->authorize('view', $project);
        } else {
            $project = $visibleProjects->first();
        }

        return Inertia::render(
            'board/backlog',
            $buildBacklogProps->execute($request, $user, $visibleProjects, $project),
        );
    }

    /**
     * Create a new planning sprint in the project.
     */
    public function store(StoreSprintRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manageSprints', $project);

        $project->sprints()->create($request->validated());

        return back();
    }

    /**
     * Start a planning sprint, rejecting if another sprint is already active.
     */
    public function start(Project $project, Sprint $sprint, StartSprintAction $startSprint): RedirectResponse
    {
        $this->authorize('manageSprints', $project);

        $startSprint->execute($project, $sprint);

        return back();
    }

    /**
     * Complete an active sprint and roll unfinished tasks into the target sprint or backlog.
     */
    public function complete(
        CompleteSprintRequest $request,
        Project $project,
        Sprint $sprint,
        CompleteSprintAction $completeSprint,
    ): RedirectResponse {
        $this->authorize('manageSprints', $project);

        $targetSprintId = $request->validated()['target_sprint_id'] ?? null;

        $completeSprint->execute(
            project: $project,
            sprint: $sprint,
            targetSprintId: $targetSprintId !== null ? (int) $targetSprintId : null,
        );

        return back();
    }

    /**
     * Assign or unassign a task's sprint.
     */
    public function assignTask(
        AssignTaskSprintRequest $request,
        Project $project,
        Task $task,
        AssignTaskSprintAction $assignTaskSprint,
    ): RedirectResponse {
        $this->authorize('manageSprints', $project);

        $sprintId = $request->validated()['sprint_id'] ?? null;
        $sprint = $sprintId !== null
            ? $project->sprints()->whereKey((int) $sprintId)->first()
            : null;

        $assignTaskSprint->execute($project, $task, $sprint);

        return back();
    }
}
