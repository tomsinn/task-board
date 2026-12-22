# Project Context Handoff — B2B Workspace Suite (Laravel 13 + React 19)

We are building a full-stack B2B Kanban, Scrum, Time Tracking, Client Invoicing, and Internal Knowledge Base application (Laravel 13, PHP 8.5, Filament v5, Inertia v3, React 19, TypeScript, Tailwind v4, Spatie Permission, Laravel Wayfinder, Pest v4 running inside Laravel Sail).

## Completed Features & Current State

All code is formatted, type-checked, and passing `./vendor/bin/sail composer check:fix` (Pint, ESLint/Prettier, `tsc --noEmit`, Larastan/PHPStan, and Pest Unit/Feature/Browser suites):

1. **Kanban Board & Inline Column Management (`board/{project?}`)**:
    - Drag-and-drop columns (`ReorderBoardColumnsAction`) and tasks (`ReorderBoardTasksAction`), inline column creation/editing/deletion (`BoardColumnController`, `CreateBoardColumnAction`, `UpdateBoardColumnAction`, `DeleteBoardColumnAction`, `BoardColumnFormDialog` gated by `board.manage`), WIP limits, quick filters (`BoardFilterBar`), `"C"` keyboard shortcut (`useBoardShortcuts`), slide-over `TaskDetailSheet` (`useTaskDetail`), logged-hours badges on `TaskCard`, and `?task={id}` URL deep-linking from Global Search and Notifications.
2. **Sprints & Backlog (`backlog/{project?}`)**:
    - `Sprint` model (`planning`, `active`, `completed`), `StartSprintAction` (max 1 active sprint per project), `CompleteSprintAction` (rolls unfinished tasks to Backlog or a planning sprint), `AssignTaskSprintAction`, `BuildBacklogPropsAction` (with granular `can.createSprint` / `can.manageSprints` props), and active sprint banner/filter on `board/show.tsx`.
3. **Collaboration, Notifications & Global UX**:
    - `TaskActivity` audit trail (`TaskObserver` + `RecordTaskActivityAction`), `TaskSubtask` checklists with progress badges, in-app `DatabaseNotification` bell (`NotificationsBell`), global search (`Cmd+K` / `Ctrl+K` via `SearchWorkspaceAction` + `GlobalSearchDialog` gated by module permissions), and header light/dark/system `ThemeToggle` (`useAppearance`).
4. **Time Tracking (`time-entries` + Global Timer + `TaskDetailSheet`)**:
    - `TimeEntry` model (`ended_at === null` = active running timer, max 1 running timer per user), `GlobalTimerWidget` in top headers, `TaskTimeTrackingSection` inside `TaskDetailSheet`, manual entry/edit dialog (`TimeEntryFormDialog`) with date + optional start time, weekly summary/daily breakdown (`BuildTimeTrackingPropsAction`), and Filament v5 `TimeEntryResource`.
5. **Internal Wiki & Knowledge Base (`wiki`)**:
    - Hierarchical `WikiPage` model (`parent_id` self-reference, team + optional project scoping, unique `(team_id, slug)`), collapsible sidebar tree (`WikiTreeSidebar` / `WikiTreeNode`), Write/Preview Markdown editor (`WikiPageEditor`), clickable emoji picker (`WikiIconPicker`), `Cmd+K` Global Search indexing, and Filament v5 `WikiPageResource`.
6. **Client Invoicing, PDF Export & Queued Email Dispatch (`invoices`, `clients`)**:
    - `Client`, `Invoice`, and `InvoiceItem` models with `InvoiceStatus` enum (`draft`, `sent`, `paid`, `void`), integer-cent (`*_cents`) and basis-point (`tax_rate_bps`) financial precision, `GenerateInvoiceFromTimeEntriesAction` (links `TimeEntry.invoice_id` to prevent double-billing), `TransitionInvoiceStatusAction` (voiding/deleting drafts detaches `time_entries`), inline `+ New Client` creation (`ClientsPanel`, `ClientFormDialog`), split generator components (`GenerateInvoiceDialog`, `InvoiceGeneratorDetailsFields`, `InvoiceUnbilledEntriesPicker`), print-ready invoice sheet (`InvoiceDocumentCard` on `invoices/show.tsx`), server-side PDF export (`barryvdh/laravel-dompdf` via `RenderInvoicePdfAction` + `resources/views/invoices/pdf.blade.php`), queued email delivery with attached PDF (`SendInvoiceEmailAction` + `InvoiceMail` `ShouldQueue` + `SendInvoiceDialog`, testable locally in Mailpit on `http://localhost:8025`), and Filament v5 `ClientResource` / `InvoiceResource`.
7. **Spatie Roles, Granular Permissions & Filament Admin (`/admin`)**:
    - Global Spatie roles (`super-admin`, `admin`, `editor`, `member`, `viewer` with `teams => false`) seeded in `PermissionSeeder` and `RoleSeeder` covering `panel.access`, `users.*`, `posts.*`, `projects.*`, `epics.*`, `tasks.*`, `board.manage`, `sprints.*`, `time-entries.*`, `wiki.*`, `clients.*`, and `invoices.*`.
    - Shared `ChecksWorkspaceAccess` policy trait (`isAdmin()`, `isMemberOfTeam()`, `isMemberOfAnyTeam()`) enforced across `ProjectPolicy`, `TaskPolicy`, `TaskCommentPolicy`, `ClientPolicy`, `InvoicePolicy`, `WikiPagePolicy`, and `TimeEntryPolicy`.
    - Frontend `usePermission()` hook (`can()`, `canManageOwned()`, `hasRole()`, `hasAnyRole()`) gating `AppSidebar` links, header timer controls, and action buttons across all pages.
    - Dynamic permission module cards in Filament `UserResource` and `RoleResource`, and reusable `App\Filament\Support\MoneyField` formatting/converting all `*_cents` fields in dollars in Filament forms and tables.
8. **Pest v4 Unit, Feature & Chromium Browser Test Suites (`tests/Unit`, `tests/Feature`, `tests/Browser`)**:
    - Shared `seedWorkspacePermissions()` and `createUserWithRole()` helpers in `tests/Pest.php`, unit tests for invoicing math/transitions/policies/time entries, feature permission matrices (`PermissionsSmokeTest`, `*PermissionsTest`), and Playwright Chromium E2E tests (`KanbanBoardBrowserTest`, `TimeTrackingBrowserTest`, `WikiBrowserTest`, `InvoicingBrowserTest`, `RoleVisibilityBrowserTest`).

## Architecture & Workflow Conventions (Codified in `.clinerules` & `AGENTS.md`)

- **Backend:** Thin controllers + `FormRequest` validation (`app/Http/Requests/<Domain>/*Request.php`) + single-responsibility Actions (`app/Actions/<Domain>/*Action.php`), `JsonResource` serialization (`->resolve($request)`) for all Inertia props, `#[Fillable]` + `casts()` on models, `ChecksWorkspaceAccess` on policies, `MoneyField` for Filament currency fields, and integer cents for currency.
- **Frontend:** Thin pages (`resources/js/pages/**/*.tsx`, <250 lines), pure helpers in `resources/js/lib/*.ts`, Inertia state/mutations in `resources/js/hooks/use-*.ts`, modular UI in `resources/js/components/<domain>/`, `usePermission()` gating, and Wayfinder route helpers (`@/actions/...`, `@/routes/...`).
- **Context & Verification:** Keep Cline prompts modular (split large modules into Backend + Frontend phases for a 120k context window), reference `@.clinerules` and `@AGENTS.md`, and end every task with `./vendor/bin/sail composer check:fix` (and `./vendor/bin/sail bin pest tests/Browser` when touching UI flows).

## Potential Next Features (Remaining / Optional Roadmap)

1. **CRM & Sales Pipeline:** `Company`, `Contact`, and `Deal` models with a drag-and-drop deal pipeline board, deal values/probabilities (`MoneyField` ready), win/loss stages, and activity notes.
2. **OKRs & Goal Tracking:** `Objective` and `KeyResult` models with percentage progress rollups, weekly check-ins, and executive dashboard widgets.
3. **Real-Time Board Sync (Laravel Reverb):** Install & configure `laravel/reverb` + Laravel Echo to broadcast live `BoardUpdated` events over private `project.{project}` channels for multi-user board collaboration.
4. **Vitest Frontend Unit Tests:** Add Vitest unit tests for pure helpers in `resources/js/lib/*.ts` (`invoicing.ts`, `time-tracking.ts`, `board-utils.ts`, `sprint-utils.ts`).

Let's pick up from here—ask me which feature we are tackling next!
