# Project Context Handoff — B2B Workspace Suite (Laravel 13 + React 19)

We are building a full-stack B2B Kanban, Scrum, Time Tracking, Client Invoicing, and Internal Knowledge Base application (Laravel 13, PHP 8.5, Filament v5, Inertia v3, React 19, TypeScript, Tailwind v4, Spatie Permission, Laravel Wayfinder, Pest running inside Laravel Sail).

## Completed Features & Current State

All code is formatted, type-checked, and passing ./vendor/bin/sail composer ci:fix (Pint, ESLint/Prettier, tsc --noEmit, Larastan/PHPStan, and Pest):

1. Kanban Board & Task Management (board/{project?}):
   • Drag-and-drop columns (ReorderBoardColumnsAction) and tasks (ReorderBoardTasksAction), WIP limits, quick filters (BoardFilterBar), "C" keyboard shortcut (useBoardShortcuts), slide-over TaskDetailSheet (useTaskDetail), logged-hours badges on TaskCard, and ?task={id} URL deep-linking from Global Search and Notifications.
2. Sprints & Backlog (backlog/{project?}):
   • Sprint model (planning, active, completed), StartSprintAction (max 1 active sprint per project), CompleteSprintAction (rolls unfinished tasks to Backlog or a planning sprint), AssignTaskSprintAction, BuildBacklogPropsAction, and active sprint banner/filter on board/show.tsx.
3. Collaboration, Notifications & Global UX:
   • TaskActivity audit trail (TaskObserver + RecordTaskActivityAction), TaskSubtask checklists with progress badges, in-app DatabaseNotification bell (NotificationsBell), global search (Cmd+K / Ctrl+K via SearchWorkspaceAction + GlobalSearchDialog), and header light/dark/system ThemeToggle (useAppearance).
4. Time Tracking (time-entries + Global Timer + TaskDetailSheet):
   • TimeEntry model (ended_at === null = active running timer, max 1 running timer per user), GlobalTimerWidget in top headers, TaskTimeTrackingSection inside TaskDetailSheet, manual entry/edit dialog (TimeEntryFormDialog) with date + optional start time, weekly summary/daily breakdown (BuildTimeTrackingPropsAction), and Filament v5 TimeEntryResource.
5. Internal Wiki & Knowledge Base (wiki):
   • Hierarchical WikiPage model (parent_id self-reference, team + optional project scoping, unique (team_id, slug)), collapsible sidebar tree (WikiTreeSidebar / WikiTreeNode), Write/Preview Markdown editor (WikiPageEditor), clickable emoji picker (WikiIconPicker), Cmd+K Global Search indexing, and Filament v5 WikiPageResource.
6. Client Invoicing from Time Entries (invoices, clients):
   • Client, Invoice, and InvoiceItem models with InvoiceStatus enum (draft, sent, paid, void), integer-cent (*_cents) and basis-point (tax_rate_bps) financial precision, GenerateInvoiceFromTimeEntriesAction (links TimeEntry.invoice_id to prevent double-billing), TransitionInvoiceStatusAction (voiding/deleting drafts detaches time_entries), inline + New Client creation (ClientsPanel, ClientFormDialog), print-ready invoice sheet (InvoiceDocumentCard on invoices/show.tsx), and Filament v5 ClientResource / InvoiceResource.

## Architecture & Workflow Conventions (Codified in .clinerules & AGENTS.md)

- Backend: Thin controllers + FormRequest validation (app/Http/Requests/<Domain>/*Request.php) + single-responsibility Actions (app/Actions/<Domain>/*Action.php), JsonResource serialization for all Inertia props, #[Fillable] + casts() on models, and integer cents for currency.
- Frontend: Thin pages (resources/js/pages/**/_.tsx), pure helpers in resources/js/lib/_.ts, Inertia state/mutations in resources/js/hooks/use-*.ts, modular UI in resources/js/components/<domain>/, and Wayfinder route helpers (@/actions/..., @/routes/...).
- Context & Verification: Keep Cline prompts modular (split large modules into Backend + Frontend phases for a 120k context window), reference @.clinerules and @AGENTS.md, and end every task with ./vendor/bin/sail composer ci:fix.

## Potential Next Features (Remaining / Optional Roadmap)

1. CRM & Sales Pipeline: Company, Contact, and Deal models with a drag-and-drop deal pipeline board, deal values/probabilities, and activity notes.
2. OKRs & Goal Tracking: Objective and KeyResult models with percentage progress rollups, weekly check-ins, and executive dashboard widgets.
3. PDF Invoice Download / Email Dispatch: Server-side PDF export (barryvdh/laravel-dompdf or Spatie Browsershot) and queued email delivery with attached PDF from invoices/{invoice}.
4. Inline Board Column Management & Real-Time Sync: Add/rename/configure board columns directly on /board and broadcast live board updates via Laravel Reverb.
5. Pest v4 Browser / E2E Tests: End-to-end browser test suite covering drag-and-drop, live timers, wiki editing, and invoice generation.
   Let's pick up from here—ask me which feature we are tackling next!
