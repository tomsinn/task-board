# Context

"Vite + Laravel 13 + Laravel Boost + Filament v5 + Inertia React + Tailwind + Cline, Strata and Qwen4-35B +
Jira clone with Team Project, BoardColumn, Epic, Task"

# Opening Command

Follow @.clinerules and @AGENTS.md.
Activate the ??? skills.

# Suggested Next Steps (Optional Polish)

If you want to keep expanding the Jira clone, here are three high-impact directions:

1. Filament v5 Admin Parity: Ensure your Filament /admin panel has full Resources/RelationManagers for Team, Project, BoardColumn (including wip_limit and is_completed), Epic, Task, and TaskComment.
2. Real-Time Multi-User Updates (Laravel Reverb): Broadcast TaskMoved, TaskUpdated, TaskCreated, and TaskCommented events on a private project.{id} channel so teammates see live board changes without refreshing.
3. Browser / E2E Tests (Pest v4 Browser Testing): Add end-to-end tests covering drag-and-drop, drawer editing, quick filters, and commenting in a real headless browser.

## Short Hand Next Steps

- Filament v5 admin resources (Team, Project, BoardColumn, Epic)
- Real-time board updates with Laravel Reverb
- Pest browser tests for the Kanban UI

---

# Project Context: Laravel 13 + Filament v5 + Inertia React Jira Clone

## Environment & Tooling

- **Stack:** PHP 8.3+, Laravel 13, Filament v5 (`/admin`), Inertia.js v3 + React 19 + TypeScript + Tailwind CSS + shadcn/ui (`/board/{project?}`), Laravel Wayfinder, Spatie Laravel Permission (`teams => false`), Spatie Laravel Query Builder.
- **Runtime:** Docker via Laravel Sail (`./vendor/bin/sail ...`). Vite auto-regenerates Wayfinder TypeScript route actions.
- **Quality Gate Command:** `./vendor/bin/sail composer check:fix` (runs Pint, ESLint/formatting via `vp check --fix`, `tsc --noEmit`, PHPStan/Larastan, and Pest tests).
- **AI Coding Setup:** Cline connected via `OpenAI Compatible` provider to Strata (`http://192.168.8`, model `qwen4-35b-a3b-ud-q4_k_xl`, `131072` context) with **Laravel Boost MCP** enabled and linked via `@AGENTS.md` in `.clinerules`.

## Domain Models & Relationships

- **Models:** `Team`, `Project`, `BoardColumn`, `Epic`, `Task`, `TaskComment`, `User` (with PHP Enums `TaskType`: `story|task|bug|subtask` and `TaskPriority`: `low|medium|high`).
- **Relationships:**
    - `Team` <-> `User` (`team_user`) and `Team` <-> `Project` (`project_team`). `Project::hasMember(User $user)` checks team membership.
    - `Project` has many `BoardColumns` (`name`, `color`, `position`, `wip_limit`, `is_completed`), `Epics`, and `Tasks`.
    - `Task` belongs to `Project` and nullable `board_column_id`, `epic_id`, `team_id`, `assignee_id`, `reporter_id`. `Task::booted()` auto-generates sequential `key` (`PROJ-1`), default `board_column_id`, `position`, and `reporter_id`.
    - `TaskComment` belongs to `Task` and `User` (`author`).

## Completed Features & Modular Architecture

All core Kanban features and Pest tests are built and passing `./vendor/bin/sail composer check:fix`:

1. **Board View & Drag-and-Drop:** `BoardController::show`, `reorderTasks`, `reorderColumns`; `useKanbanBoard` (`resources/js/hooks/use-kanban-board.ts`), `KanbanColumn`, `TaskCard`, `ProjectSwitcher`, WIP limit badges.
2. **Task Detail Drawer (`Sheet`):** Click a `TaskCard` to open `TaskDetailSheet` (`PATCH /board/{project}/tasks/{task}` and `DELETE /board/{project}/tasks/{task}`). Uses `useTaskDetail` hook, pure transforms in `resources/js/lib/task-form.ts`, and shared `TaskDetailForm`.
3. **Quick "+ Create Task":** Header `+ Create task` button and per-column `+ Add task` button (`POST /board/{project}/tasks`) via `CreateTaskSheet` and `useCreateTask`.
4. **Board Search & Quick Filters:** Client-side filtering (`search`, `myIssuesOnly`, `assigneeId`, `type`, `epicId`) via `BoardFilterBar` and `filterBoardColumns()` in `resources/js/lib/board-utils.ts` (drag-and-drop disables automatically while filters are active).
5. **Empty-Projects Guard:** `BoardController::show` returns `currentProject: null` when a user has no assigned projects, rendering `BoardEmptyState`.
6. **Task Comments:** `TaskComment` model/migration + `POST/DELETE /board/{project}/tasks/{task}/comments` rendered in `TaskCommentsSection` via `useTaskComments`.

## Coding Conventions for New Features

- Keep React components small and declarative; put pure data transforms in `resources/js/lib/` and Inertia/Wayfinder mutations in `resources/js/hooks/`.
- Always use Wayfinder generated route actions instead of hardcoded URLs.
- Enforce `ProjectPolicy` (`updateBoard`) and project scoping on all board endpoints, and write Pest feature tests in `tests/Feature/Board/`.

## Next Potential Features

1. **Inline Column Management on the Board:** Rename columns (`PATCH /board/{project}/columns/{column}`), add/delete columns, and configure `wip_limit` / `is_completed` without going to `/admin`.
2. **Filament v5 Admin Parity:** Complete/refine Filament Resources and RelationManagers for `Team`, `Project`, `BoardColumn`, `Epic`, `Task`, and `TaskComment`.
3. **Real-Time Multi-User Sync (Laravel Reverb):** Broadcast task/column/comment updates on a private `project.{id}` channel.
4. **Browser / E2E Tests (Pest v4 Browser Testing):** End-to-end tests for drag-and-drop, drawers, filters, and comments.

# Latest Functionality

I recommend building Sprints & Backlog Planning first, followed by Activity Audit Logs and In-App Notifications. In real-world B2B Jira clones, once a team has a working Kanban board, their immediate next pain point is separating future ideas (backlog) from active commitments (sprints), tracking who changed what, and alerting assignees when work moves.

Recommended Roadmap for Business Domain Features

Priority Feature Core Models & Changes Business Value

1. Sprints & Backlog Time-boxed sprints (planning, active, completed) + a Backlog view for unassigned tasks Sprint model (project_id, name, goal, starts_at, ends_at, status), nullable sprint_id on Task, Backlog page + active sprint filter on board/show Separates unscheduled backlog items from active sprint work; enables sprint completion rollovers.
2. Task Activity Log Immutable audit trail of status moves, assignee changes, priority shifts, and edits TaskActivity model (task_id, user_id, action, changes JSON) via TaskObserver, rendered in TaskDetailSheet Gives managers and teammates full accountability on why a task moved or slipped.
3. Subtasks / Checklists Lightweight actionable steps inside a task card Subtask model (task_id, title, is_completed, position), progress badge (2/5) on TaskCard Breaks stories into granular daily steps without cluttering the main board columns.
4. In-App Notifications Alerts when a user is assigned a task, mentioned, or receives a comment Laravel DatabaseNotification + bell popover in header (notifications table) Keeps team members responsive without manually checking every board.
