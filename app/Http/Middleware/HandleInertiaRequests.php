<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Resources\TimeEntryResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $shared = [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user()?->getRoleNames() ?? [],
                'permissions' => $request->user()?->getAllPermissions()->pluck('name') ?? [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];

        $user = $request->user();

        if ($user !== null) {
            $shared['notifications'] = $this->notifications($user);
            $activeTimer = $this->activeTimerPayload($request, $user);
            $shared['activeTimer'] = $activeTimer['entry'];
            $shared['activeTimerElapsedSeconds'] = $activeTimer['elapsed_seconds'];
            $shared['timerProjects'] = $this->timerProjects($user);
            $shared['teams'] = $this->teams($user);
        }

        return $shared;
    }

    /**
     * Build the shared live timer payload for a user: the running entry
     * (when any) together with the server-computed elapsed seconds. The
     * elapsed value travels with the page so the SSR-rendered clock and
     * the hydrated client render start from an identical value before the
     * client-side one second interval takes over.
     *
     * @return array{entry: array<string, mixed>|null, elapsed_seconds: int|null}
     */
    private function activeTimerPayload(Request $request, User $user): array
    {
        $entry = TimeEntry::query()
            ->running()
            ->where('user_id', $user->getKey())
            ->with(['project', 'task', 'user'])
            ->latest('started_at')
            ->first();

        if ($entry === null) {
            return ['entry' => null, 'elapsed_seconds' => null];
        }

        return [
            'entry' => (array) TimeEntryResource::make($entry)->resolve($request),
            'elapsed_seconds' => (int) $entry->started_at->diffInSeconds(now(), true),
        ];
    }

    /**
     * Build the lightweight projects and open tasks payload for quick timer starts.
     *
     * @return array<int, array{id: int, name: string, key: string, tasks: array<int, array{id: int, key: string|null, title: string}>}>
     */
    private function timerProjects(User $user): array
    {
        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'key']);

        $tasks = Task::query()
            ->select(['id', 'project_id', 'key', 'title'])
            ->whereIn('project_id', $projects->pluck('id'))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('board_column_id')
                ->orWhereHas('boardColumn', fn (Builder $columnQuery): Builder => $columnQuery->where('is_completed', false)))
            ->orderBy('title')
            ->get()
            ->groupBy('project_id');

        return $projects
            ->map(fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
                'tasks' => $tasks
                    ->get($project->getKey(), collect())
                    ->map(fn (Task $task): array => [
                        'id' => (int) $task->getKey(),
                        'key' => $task->key,
                        'title' => $task->title,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Build the shared teams payload for a user (id/name pairs).
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function teams(User $user): array
    {
        // Admins manage teams they are not necessarily attached to, so they
        // receive every team while regular members only see their own.
        $teams = $user->hasAnyRole(['super-admin', 'admin'])
            ? Team::query()->orderBy('name')
            : $user->teams()->orderBy('teams.name');

        return $teams
            ->get(['teams.id', 'teams.name'])
            ->map(fn (Team $team): array => [
                'id' => (int) $team->getKey(),
                'name' => $team->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Build the shared in-app notifications payload for a user.
     *
     * @return array{unreadCount: int, items: list<array{id: string, data: array<string, mixed>, read_at: string|null, created_at: string|null}>}
     */
    private function notifications(User $user): array
    {
        return [
            'unreadCount' => $user->unreadNotifications()->count(),
            'items' => array_values(
                $user->notifications()
                    ->latest()
                    ->limit(10)
                    ->get()
                    ->map(fn (DatabaseNotification $notification): array => [
                        'id' => $notification->id,
                        'data' => $notification->data,
                        'read_at' => $notification->read_at?->toIso8601String(),
                        'created_at' => $notification->created_at?->toIso8601String(),
                    ])
                    ->all()
            ),
        ];
    }
}
