# B2B Project Management, Scrum, Time Tracking, Invoicing & Wiki Suite

A full-stack B2B Kanban, Scrum, Time Tracking, Client Invoicing, and Internal Knowledge Base workspace built with **Laravel 13**, **PHP 8.5**, **React 19**, **Inertia.js v3**, **Filament v5**, and **Spatie Permission**. Designed around strict modularity, role-based access control, type-safe routing, and single-responsibility backend actions.

---

## Project Overview & Key Features

### Kanban Board & Task Management

- **Interactive Board (`board/{project?}`)**: Drag-and-drop columns and tasks with column WIP (Work-In-Progress) limits, inline column creation/editing/deletion (`BoardColumnFormDialog`), and quick filters (`BoardFilterBar`).
- **Slide-Over Task Drawer (`TaskDetailSheet`)**: Inspect and update task details, checklists/subtasks with live progress indicators, logged time entries, threaded comments, and chronological activity logs without leaving the board, plus deep-linking via `?task={id}`.
- **Logged-Hours Badges & Shortcuts**: View logged hours and active timer indicators directly on `TaskCard`, quick-create tasks with `C`, and search tasks, projects, epics, and wiki pages across visible teams via `Cmd+K` / `Ctrl+K`.

### Scrum & Backlog Management

- **Sprint Lifecycle (`backlog/{project?}`)**: Create, start, and complete sprints (`planning`, `active`, `completed`) with automatic enforcement of a single active sprint per project.
- **Rollover & Filtering**: Roll unfinished tasks back to the backlog or into an upcoming planning sprint upon completion, and filter the active board by sprint.

### Time Tracking & Reporting

- **Global Live Timer**: Start and stop a live ticking timer (`HH:MM:SS`) from the top navigation bar on any page (or directly inside `TaskDetailSheet`), automatically stopping any previously running timer.
- **Manual Time Logs & Weekly Timesheets (`time-entries`)**: Log or edit manual entries with date and optional start time, mark billable vs. non-billable hours, and review weekly totals and daily breakdowns.

### Client Invoicing, PDF Export & Email Dispatch

- **Time-to-Invoice Conversion (`invoices`)**: Convert unbilled billable `TimeEntry` logs directly into itemized client invoices with integer-cent rate and basis-point tax precision, automatic `invoice_id` linking to prevent double-billing, and live subtotal/tax/total previews.
- **Invoice Lifecycle, PDF & Queued Email (`invoices/{invoice}`)**: Manage clients and default hourly rates, transition invoices through `draft`, `sent`, `paid`, and `void` (automatically returning voided/deleted draft hours to the unbilled pool), download server-rendered PDFs (`barryvdh/laravel-dompdf`), and dispatch queued invoice emails with attached PDFs (`InvoiceMail`, testable locally via Mailpit).

### Internal Wiki & Knowledge Base

- **Hierarchical Team & Project Docs (`wiki`)**: Organize documentation in a collapsible nested page tree scoped by team and optional project, complete with pinned pages, reading-time estimates, and breadcrumb navigation.
- **Markdown Editor & Emoji Picker**: Author documentation with a Write/Preview Markdown editor, clickable emoji picker (`WikiIconPicker`), and instant `Cmd+K` / `Ctrl+K` Global Search indexing.

### Role-Based Access Control, Collaboration & Admin

- **Spatie Roles & Granular Permissions**: Global roles (`super-admin`, `admin`, `editor`, `member`, `viewer`) paired with team/project-scoped policies (`ChecksWorkspaceAccess`) and frontend `usePermission()` gating across navigation, routes, and UI actions.
- **Workspace Teams (`teams`)**: Manage member rosters and linked projects per team, with workspace visibility scoped to team membership, and team creation, editing, and deletion gated to admin roles via `TeamPolicy` (`teams.*` permissions).
- **Audit Trail & Notifications**: Automatic human-readable activity logs (`TaskObserver`) and in-app database notifications that deep-link straight to the relevant task drawer.
- **Team-Scoped Visibility & Dashboard (`dashboard`)**: Executive KPI cards, priority assigned-task queues, project progress rollups, and header light/dark/system theme switching (`ThemeToggle`).
- **Filament v5 Admin Panel (`/admin`)**: Full administrative management for users, roles & dynamic permission cards, teams, projects, board columns, epics, tasks, comments, time entries, clients, invoices, and wiki pages (with dollar-formatted currency inputs/columns via `MoneyField`).

---

## Tech Stack

| Layer                | Technologies                                                                                                            |
| :------------------- | :---------------------------------------------------------------------------------------------------------------------- |
| **Backend**          | PHP 8.5, Laravel 13, Filament v5, Laravel Fortify, Spatie Permission, Spatie Query Builder, Laravel DomPDF              |
| **Frontend**         | React 19, TypeScript, Inertia.js v3, Tailwind CSS v4, shadcn/ui, Laravel Wayfinder                                      |
| **Environment & QA** | Laravel Sail (Docker), Mailpit, Pest v4 (Unit, Feature & Browser/Playwright), PHP Insights, Larastan, Pint, Vite+, Knip |

---

## Architecture Highlights

This codebase enforces strict separation of concerns across both backend and frontend layers:

- **Thin Controllers & Single-Responsibility Actions**: Controllers handle policy authorization and typed `FormRequest` validation, delegating all business logic and prop assembly to dedicated `app/Actions/<Domain>/*Action.php` classes.
- **Policy-Driven Access Control**: Policies combine Spatie permissions (`teams.*`, `tasks.*`, `board.manage`, `sprints.*`, `time-entries.*`, `wiki.*`, `clients.*`, `invoices.*`) with team/project membership via `ChecksWorkspaceAccess`.
- **Explicit Payload Serialization**: All Eloquent models passed to Inertia are serialized through `app/Http/Resources/*Resource.php` with eager-loaded relations to eliminate N+1 queries.
- **End-to-End Type-Safe Routing**: Laravel Wayfinder generates TypeScript route and controller action helpers (`@/actions/...`, `@/routes/...`), eliminating hardcoded URLs.
- **Modular React Architecture**: Pages (`resources/js/pages/**/*.tsx`) act as thin composition shells backed by framework-agnostic helpers (`resources/js/lib/*.ts`), custom Inertia state/mutation hooks (`resources/js/hooks/use-*.ts`), and domain-scoped UI components (`resources/js/components/<domain>/`).

---

## Local Setup (Laravel Sail)

### Prerequisites

- Docker Desktop (running)
- PHP 8.5+ and Composer locally (or an existing `sail` shell alias: `alias sail='[ -f sail ] && sh sail || sh vendor/bin/sail'`)

### First-Time Installation

1. **Clone the repository and copy environment variables:**

    ```bash
    cp .env.example .env
    ```

2. **Install PHP dependencies and start Sail containers:**

    ```bash
    composer install
    ./vendor/bin/sail up -d
    ```

3. **Generate the application key, run migrations with seed data, and install frontend packages:**

    ```bash
    ./vendor/bin/sail artisan key:generate
    ./vendor/bin/sail artisan migrate:fresh --seed
    ./vendor/bin/sail npm install
    ```

4. **Generate Wayfinder TypeScript routes and build frontend assets:**

    ```bash
    ./vendor/bin/sail artisan wayfinder:generate
    ./vendor/bin/sail npm run build
    ```

### Application URLs & Local Services

- **Workspace App:** `http://localhost`
- **Filament Admin Panel:** `http://localhost/admin`
- **Mailpit Web Inbox:** `http://localhost:8025` (captures queued invoice emails when running `./vendor/bin/sail artisan queue:work`)
- **Seeded Demo Accounts** (password: `password` for all):
    - `super@example.com` (`super-admin`)
    - `admin@example.com` (`admin`)
    - `editor@example.com` (`editor`)
    - `member@example.com` (`member`)
    - `viewer@example.com` (`viewer`, read-only)

---

## Development & CI Commands

All commands should be executed inside the Docker environment via `./vendor/bin/sail`:

| Task                          | Command                                                  | Description                                                                                                   |
| :---------------------------- | :------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------ |
| **Start Containers**          | `./vendor/bin/sail up -d`                                | Start all Docker services in detached mode                                                                    |
| **Stop Containers**           | `./vendor/bin/sail down`                                 | Stop and remove running Sail containers                                                                       |
| **Dev Server (Full)**         | `./vendor/bin/sail composer run dev`                     | Run Vite, queue worker, and log tail concurrently                                                             |
| **Dev Server (Vite)**         | `./vendor/bin/sail npm run dev`                          | Start the Vite frontend dev server with HMR                                                                   |
| **Queue Worker**              | `./vendor/bin/sail artisan queue:work`                   | Process queued jobs (such as `InvoiceMail` PDF email delivery)                                                |
| **Reset Database**            | `./vendor/bin/sail artisan migrate:fresh --seed`         | Drop all tables, re-run migrations, and seed permissions, roles & demo data                                   |
| **Wayfinder Sync**            | `./vendor/bin/sail artisan wayfinder:generate`           | Regenerate TypeScript route definitions after editing `routes/web.php`                                        |
| **Format Code**               | `./vendor/bin/sail composer lint`                        | Auto-format PHP files using Laravel Pint                                                                      |
| **Static Analysis**           | `./vendor/bin/sail composer types:check`                 | Run Larastan / PHPStan static analysis                                                                        |
| **PHP Insights & Audit**      | `./vendor/bin/sail artisan insights --no-interaction`    | Run PHP Insights quality scorecard and Composer dependency security audit                                     |
| **Frontend Arch & Dead Code** | `./vendor/bin/sail npm run arch:check`                   | Run Knip to detect unused frontend files, exports, types, and npm dependencies                                |
| **Unit & Feature Tests**      | `./vendor/bin/sail artisan test --exclude-group=browser` | Execute Pest unit and feature test suites                                                                     |
| **Frontend Unit Tests**       | `./vendor/bin/sail npm test`                             | Run the `vite-plus/test` suite (`resources/js/**/*.test.ts`) covering pure helpers in `resources/js/lib/*.ts` |
| **Browser E2E Tests**         | `./vendor/bin/sail composer test:browser`                | Execute Pest v4 Chromium browser end-to-end tests                                                             |
| **CI Check (Read-Only)**      | `./vendor/bin/sail composer ci:check`                    | Verify Pint, Vite+, `tsc`, frontend unit tests, Knip, `npm audit`, Larastan, PHP Insights, and Pest tests     |
| **Check & Fix Suite**         | `./vendor/bin/sail composer check:fix`                   | Auto-fix formatting/linting and run full type checks, Knip, PHP Insights, and Pest tests                      |
