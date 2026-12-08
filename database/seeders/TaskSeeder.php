<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class TaskSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ($this->taskData() as $projectKey => $projectTasks) {
            /** @var Project $project */
            $project = Project::query()->where('key', $projectKey)->firstOrFail();

            $teamMembers = $this->resolveTeamMembers($project);

            foreach ($projectTasks as $index => $taskData) {
                $team = Team::query()
                    ->whereHas('projects', fn ($query) => $query->whereKey($project))
                    ->orderBy('id')
                    ->first();

                $key = $project->key.'-'.($index + 1);

                Task::firstOrCreate(
                    ['key' => $key],
                    [
                        'project_id' => $project->id,
                        'epic_id' => $project->epics()
                            ->where('name', $taskData['epic'])
                            ->value('id'),
                        'team_id' => $team?->id,
                        'board_column_id' => $project->boardColumns()
                            ->where('name', $taskData['column'])
                            ->value('id'),
                        'assignee_id' => $this->resolveMember($teamMembers, $taskData['assignee_offset'])?->id,
                        'reporter_id' => $this->resolveMember($teamMembers, $taskData['assignee_offset'] + 1)?->id,
                        'title' => $taskData['title'],
                        'description' => $taskData['description'],
                        'priority' => $taskData['priority'],
                        'type' => $taskData['type'],
                        'due_date' => $taskData['due'] === null ? null : now()->modify($taskData['due'])->toDateString(),
                    ]
                );
            }
        }
    }

    /**
     * Realistic Jira-style task data per project.
     *
     * @return array<string, list<array{title: string, description: string, type: TaskType, priority: TaskPriority, column: string, epic: string, due: string|null, assignee_offset: int}>>
     */
    private function taskData(): array
    {
        return [
            'PORT' => [
                [
                    'title' => 'Design new customer onboarding flow',
                    'description' => 'Create high-fidelity mockups for the redesigned signup and first-run experience, including empty states and error handling.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::High,
                    'column' => 'In Progress',
                    'epic' => 'Self-Service Onboarding',
                    'due' => '+5 days',
                    'assignee_offset' => 0,
                ],
                [
                    'title' => 'Implement email verification for new signups',
                    'description' => 'Send a signed verification link on signup and block portal access until the email address is confirmed.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Medium,
                    'column' => 'To Do',
                    'epic' => 'Self-Service Onboarding',
                    'due' => '+10 days',
                    'assignee_offset' => 1,
                ],
                [
                    'title' => 'Add usage-based billing summary page',
                    'description' => 'Show monthly usage breakdown, current plan, and upcoming invoice estimate in the billing section.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::High,
                    'column' => 'In Review',
                    'epic' => 'Account Settings & Billing',
                    'due' => '+3 days',
                    'assignee_offset' => 2,
                ],
                [
                    'title' => 'Fix invoice PDF download returning 500',
                    'description' => 'Customers on legacy plans hit a 500 when downloading invoices older than 12 months. Null-check the legacy invoice fixture.',
                    'type' => TaskType::Bug,
                    'priority' => TaskPriority::High,
                    'column' => 'In Progress',
                    'epic' => 'Account Settings & Billing',
                    'due' => '-2 days',
                    'assignee_offset' => 3,
                ],
                [
                    'title' => 'Migrate password field to hashed input component',
                    'description' => 'Replace the plain password input with the shared hashed component and add a password strength indicator.',
                    'type' => TaskType::Subtask,
                    'priority' => TaskPriority::Low,
                    'column' => 'To Do',
                    'epic' => 'Account Settings & Billing',
                    'due' => null,
                    'assignee_offset' => 0,
                ],
                [
                    'title' => 'Set up transactional email templates',
                    'description' => 'Create reusable Blade templates for welcome, verification, and password reset emails with plain-text fallbacks.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Medium,
                    'column' => 'Done',
                    'epic' => 'Notifications & Email',
                    'due' => '-7 days',
                    'assignee_offset' => 1,
                ],
                [
                    'title' => 'Add in-app notification center',
                    'description' => 'Bell dropdown listing recent notifications with unread badge, mark-all-as-read, and deep links to the related record.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::Medium,
                    'column' => 'In Progress',
                    'epic' => 'Notifications & Email',
                    'due' => '+8 days',
                    'assignee_offset' => 2,
                ],
                [
                    'title' => 'Ship weekly digest email',
                    'description' => 'Weekly product digest was promised to beta customers last sprint. Reschedule and validate template rendering across clients.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Medium,
                    'column' => 'To Do',
                    'epic' => 'Notifications & Email',
                    'due' => '-4 days',
                    'assignee_offset' => 3,
                ],
                [
                    'title' => 'Audit accessibility of portal forms',
                    'description' => 'Run axe-core scans on all portal forms and fix the critical violations (missing labels, contrast, focus order).',
                    'type' => TaskType::Subtask,
                    'priority' => TaskPriority::Low,
                    'column' => 'Done',
                    'epic' => 'Self-Service Onboarding',
                    'due' => '-10 days',
                    'assignee_offset' => 0,
                ],
            ],
            'API' => [
                [
                    'title' => 'Version the public REST API (v2)',
                    'description' => 'Introduce URI-based versioning with a deprecation policy for v1 and an OpenAPI 3.1 spec generated from the routes.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::High,
                    'column' => 'In Progress',
                    'epic' => 'Public API v2',
                    'due' => '+12 days',
                    'assignee_offset' => 0,
                ],
                [
                    'title' => 'Add cursor-based pagination to list endpoints',
                    'description' => 'Replace offset pagination with cursors on all list endpoints to keep response times flat on large collections.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Medium,
                    'column' => 'To Do',
                    'epic' => 'Public API v2',
                    'due' => '+9 days',
                    'assignee_offset' => 1,
                ],
                [
                    'title' => 'Rate limiter leaks memory under load',
                    'description' => 'The Redis-backed limiter accumulates keys when clients disconnect mid-request. Cap key TTL and add a regression test.',
                    'type' => TaskType::Bug,
                    'priority' => TaskPriority::High,
                    'column' => 'In Progress',
                    'epic' => 'Rate Limiting & Throttling',
                    'due' => '-1 days',
                    'assignee_offset' => 2,
                ],
                [
                    'title' => 'Configure per-tier API rate limits',
                    'description' => 'Free: 60 req/min, Pro: 600 req/min, Enterprise: custom. Return proper 429 responses with Retry-After headers.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::High,
                    'column' => 'In Review',
                    'epic' => 'Rate Limiting & Throttling',
                    'due' => '+2 days',
                    'assignee_offset' => 3,
                ],
                [
                    'title' => 'QA: verify webhook delivery retries',
                    'description' => 'Exercise the retry queue with simulated endpoint failures and confirm exponential backoff plus dead-letter handling.',
                    'type' => TaskType::Subtask,
                    'priority' => TaskPriority::Medium,
                    'column' => 'QA Testing',
                    'epic' => 'Public API v2',
                    'due' => '+4 days',
                    'assignee_offset' => 0,
                ],
                [
                    'title' => 'Emit structured JSON logs for all API requests',
                    'description' => 'Standardize request logging with correlation IDs, user context, and duration fields for log aggregation.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Medium,
                    'column' => 'Done',
                    'epic' => 'Observability & Monitoring',
                    'due' => '-6 days',
                    'assignee_offset' => 1,
                ],
                [
                    'title' => 'Add Prometheus metrics endpoint',
                    'description' => 'Expose request rate, latency histograms, and error rates so the platform team can wire up Grafana dashboards.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Low,
                    'column' => 'QA Testing',
                    'epic' => 'Observability & Monitoring',
                    'due' => '-3 days',
                    'assignee_offset' => 2,
                ],
                [
                    'title' => 'Document error response conventions',
                    'description' => 'Write the RFC-style guide for error payloads (code, message, details) and update the developer portal examples.',
                    'type' => TaskType::Subtask,
                    'priority' => TaskPriority::Low,
                    'column' => 'Done',
                    'epic' => 'Public API v2',
                    'due' => '-9 days',
                    'assignee_offset' => 3,
                ],
            ],
            'MOB' => [
                [
                    'title' => 'Implement offline task caching',
                    'description' => 'Cache the active board locally with SQLite so users can view and edit tasks without connectivity, then sync on reconnect.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::High,
                    'column' => 'In Progress',
                    'epic' => 'Offline Mode',
                    'due' => '+7 days',
                    'assignee_offset' => 0,
                ],
                [
                    'title' => 'Resolve sync conflicts between devices',
                    'description' => 'Define last-write-wins with a server tiebreaker and surface conflicts to the user in the sync log.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::High,
                    'column' => 'To Do',
                    'epic' => 'Offline Mode',
                    'due' => '+14 days',
                    'assignee_offset' => 1,
                ],
                [
                    'title' => 'Set up FCM and APNs push pipelines',
                    'description' => 'Register devices, store tokens per user, and fan out task assignment and mention notifications to both platforms.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::High,
                    'column' => 'In Review',
                    'epic' => 'Push Notifications',
                    'due' => '+1 days',
                    'assignee_offset' => 2,
                ],
                [
                    'title' => 'App crashes when resuming from background',
                    'description' => 'NullPointerException on Android 14 when the board list is recreated after process death. Restore state from the saved instance.',
                    'type' => TaskType::Bug,
                    'priority' => TaskPriority::High,
                    'column' => 'In Progress',
                    'epic' => 'Mobile App Redesign',
                    'due' => '-2 days',
                    'assignee_offset' => 3,
                ],
                [
                    'title' => 'Redesign home dashboard cards',
                    'description' => 'Apply the new visual language to my-work, recent projects, and activity cards; update spacing tokens.',
                    'type' => TaskType::Story,
                    'priority' => TaskPriority::Medium,
                    'column' => 'To Do',
                    'epic' => 'Mobile App Redesign',
                    'due' => '+10 days',
                    'assignee_offset' => 0,
                ],
                [
                    'title' => 'QA: regression test notification deep links',
                    'description' => 'Verify every notification type opens the correct screen on cold start, warm start, and while the app is backgrounded.',
                    'type' => TaskType::Subtask,
                    'priority' => TaskPriority::Medium,
                    'column' => 'In Review',
                    'epic' => 'Push Notifications',
                    'due' => '+5 days',
                    'assignee_offset' => 1,
                ],
                [
                    'title' => 'Add biometric app lock',
                    'description' => 'Support Face ID and fingerprint unlock with a PIN fallback, respecting the OS biometric availability state.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Low,
                    'column' => 'Done',
                    'epic' => 'Mobile App Redesign',
                    'due' => '-8 days',
                    'assignee_offset' => 2,
                ],
                [
                    'title' => 'Localize app into Spanish and German',
                    'description' => 'Extract strings, wire up the i18n catalog, and translate the 40 highest-traffic screens with native reviewers.',
                    'type' => TaskType::Task,
                    'priority' => TaskPriority::Low,
                    'column' => 'To Do',
                    'epic' => 'Mobile App Redesign',
                    'due' => '+21 days',
                    'assignee_offset' => 3,
                ],
                [
                    'title' => 'Fix flaky board drag-and-drop tests',
                    'description' => 'Espresso drag tests fail intermittently in CI. Stabilize timings before the release train cuts over.',
                    'type' => TaskType::Subtask,
                    'priority' => TaskPriority::Medium,
                    'column' => 'In Progress',
                    'epic' => 'Mobile App Redesign',
                    'due' => '-5 days',
                    'assignee_offset' => 0,
                ],
            ],
        ];
    }

    /**
     * Collect the users attached to the project's teams, de-duplicated.
     *
     * @return Collection<int, User>
     */
    private function resolveTeamMembers(Project $project): Collection
    {
        return $project->teams()
            ->with('users')
            ->get()
            ->pluck('users')
            ->flatten()
            ->unique('id')
            ->values();
    }

    /**
     * Pick a team member by offset, wrapping around the collection.
     *
     * @param  Collection<int, User>  $members
     */
    private function resolveMember(Collection $members, int $offset): ?User
    {
        if ($members->isEmpty()) {
            return null;
        }

        return $members->get($offset % $members->count());
    }
}
