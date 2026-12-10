<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\TimeTracking\BuildTimeTrackingPropsAction;
use App\Actions\TimeTracking\CreateManualTimeEntryAction;
use App\Actions\TimeTracking\StartTimerAction;
use App\Actions\TimeTracking\StopTimerAction;
use App\Actions\TimeTracking\UpdateTimeEntryAction;
use App\Http\Requests\TimeTracking\StartTimerRequest;
use App\Http\Requests\TimeTracking\StoreTimeEntryRequest;
use App\Http\Requests\TimeTracking\TimeEntriesIndexRequest;
use App\Http\Requests\TimeTracking\UpdateTimeEntryRequest;
use App\Models\Project;
use App\Models\TimeEntry;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TimeEntryController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the time tracking overview for the authenticated user.
     */
    public function index(
        TimeEntriesIndexRequest $request,
        BuildTimeTrackingPropsAction $buildTimeTrackingProps,
    ): Response {
        $this->authorize('viewAny', TimeEntry::class);

        $validated = $request->validated();

        return Inertia::render(
            'time-entries/index',
            $buildTimeTrackingProps->execute(
                $request,
                $request->user(),
                isset($validated['week_start']) ? (string) $validated['week_start'] : null,
                isset($validated['project_id']) ? (int) $validated['project_id'] : null,
                $request->has('billable') ? $request->boolean('billable') : null,
            ),
        );
    }

    /**
     * Manually log a completed time entry.
     */
    public function store(StoreTimeEntryRequest $request, CreateManualTimeEntryAction $createManualTimeEntry): RedirectResponse
    {
        $project = Project::findOrFail($request->integer('project_id'));

        $this->authorize('create', [TimeEntry::class, $project]);

        $createManualTimeEntry->execute($request->user(), $project, $request->validated());

        return back();
    }

    /**
     * Start a new timer, stopping any currently running one.
     */
    public function start(StartTimerRequest $request, StartTimerAction $startTimer): RedirectResponse
    {
        $project = Project::findOrFail($request->integer('project_id'));

        $this->authorize('create', [TimeEntry::class, $project]);

        $startTimer->execute($request->user(), $project, $request->validated());

        return back();
    }

    /**
     * Stop the timer of the given time entry.
     */
    public function stop(TimeEntry $timeEntry, StopTimerAction $stopTimer): RedirectResponse
    {
        $this->authorize('update', $timeEntry);

        $stopTimer->execute($timeEntry);

        return back();
    }

    /**
     * Update the given time entry.
     */
    public function update(UpdateTimeEntryRequest $request, TimeEntry $timeEntry, UpdateTimeEntryAction $updateTimeEntry): RedirectResponse
    {
        $this->authorize('update', $timeEntry);

        $updateTimeEntry->execute($timeEntry, $request->validated());

        return back();
    }

    /**
     * Delete the given time entry.
     */
    public function destroy(TimeEntry $timeEntry): RedirectResponse
    {
        $this->authorize('delete', $timeEntry);

        $timeEntry->delete();

        return back();
    }
}
