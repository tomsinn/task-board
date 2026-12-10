# Project Context Handoff — Laravel 13 + React 19 Jira / Kanban Clone

We are building a B2B Kanban & Scrum project management app (**Laravel 13, PHP 8.5, Filament v5, Inertia v3, React 19, TypeScript, Tailwind v4, Spatie Permission, Laravel Wayfinder, Pest** running inside **Laravel Sail**).

## Completed Features & Current State

All code is formatted, type-checked, and passing `./vendor/bin/sail composer ci:fix` (Pint, ESLint/Prettier, `tsc --noEmit`, Larastan/PHPStan, and Pest):

1. **Kanban Board & Task Management (`board/{project?}`)**:
    - Drag-and-drop columns (`ReorderBoardColumnsAction`) and tasks (`ReorderBoardTasksAction`), WIP limits, quick filters (`BoardFilterBar`), `"C"` keyboard shortcut (`useBoardShortcuts`), and slide-over `TaskDetailSheet` (`useTaskDetail`).
2. **Dashboard (`dashboard`)**:
    - KPI stats row, priority assigned-task queue (capped at 8, earliest due date first), and per-project progress cards (`BuildDashboardPropsAction`).
3. **Sprints & Backlog (`backlog/{project?}`)**:
    - `Sprint` model (`planning`, `active`, `completed`), `StartSprintAction` (max 1 active sprint per project), `CompleteSprintAction` (rolls unfinished tasks to Backlog or a planning sprint), `AssignTaskSprintAction`, `BuildBacklogPropsAction`, Filament `SprintsRelationManager`, and active sprint banner/filter on `board/show.tsx`.
4. **Task Activity Audit Trail (`TaskActivity`)**:
    - `TaskObserver` + `RecordTaskActivityAction` (also called on cross-column bulk moves in `ReorderBoardTasksAction`), storing pre-resolved human-readable `from` / `to` labels in JSON and rendering chronologically in `TaskActivityTimeline`.
5. **Subtasks / Checklists (`TaskSubtask`)**:
    - Auto-incrementing `position`, `TaskSubtaskController` (`store`, `toggle`, `destroy`), `TaskSubtasksSection` with progress bar in `TaskDetailSheet`, and live `completed/total` badge on `TaskCard`.
6. **In-App Notifications (`DatabaseNotification`)**:
    - `TaskAssignedNotification` (via `TaskObserver`) and `TaskCommentedNotification` (via `NotifyTaskCommentedAction`), shared globally via `HandleInertiaRequests` (`notifications.unreadCount` + latest 10 `items`), and rendered in `NotificationsBell`.
7. **Global Search (`Cmd+K` / `Ctrl+K`)**:
    - `SearchWorkspaceAction` + `SearchController` (`GET /search?q=`), `useGlobalSearch` (200ms debounce + `AbortController`), and `GlobalSearchDialog` mounted in `AppSidebarHeader` and `AppHeader`.

## Architecture & Workflow Conventions (Codified in `.clinerules`)

- **Backend**: Thin controllers + single-responsibility Actions (`app/Actions/<Domain>/*Action.php`), `JsonResource` serialization for all Inertia props, `->scopeBindings()` on `board/{project}` routes, `$project !== null && $project->exists` on optional `{project?}` parameters, `#[Fillable]` + `casts()` on models.
- **Frontend**: Thin pages (`resources/js/pages/**/*.tsx`), pure helpers in `resources/js/lib/*.ts`, Inertia state/mutations in `resources/js/hooks/use-*.ts`, modular UI in `resources/js/components/<domain>/`, Wayfinder route helpers (`@/actions/...`, `@/routes/...`).
- **Verification**: Generate Cline prompts referencing `@.clinerules` and `@AGENTS.md`, ending with `./vendor/bin/sail composer ci:fix`.

## Next Feature to Build

Let's pick up from here—ask me which feature we are tackling next (e.g., **Deep-linking into `TaskDetailSheet` via `?task={id}` from Search/Notifications**, **Task Labels/Tags**, or **Sprint Assignment inside `TaskDetailSheet`**).

## Potential Future Features

1. **Inline Column Management on the Board:** Rename columns (`PATCH /board/{project}/columns/{column}`), add/delete columns, and configure `wip_limit` / `is_completed` without going to `/admin`.
2. **Filament v5 Admin Parity:** Complete/refine Filament Resources and RelationManagers for `Team`, `Project`, `BoardColumn`, `Epic`, `Task`, and `TaskComment`.
3. **Real-Time Multi-User Sync (Laravel Reverb):** Broadcast task/column/comment updates on a private `project.{id}` channel.
4. **Browser / E2E Tests (Pest v4 Browser Testing):** End-to-end tests for drag-and-drop, drawers, filters, and comments.
