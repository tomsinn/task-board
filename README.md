# Project Overview & Key Features

Give a high-level summary of the B2B Kanban & Scrum capabilities so readers don't have to dig through code to see what's built:

- Kanban Board: Drag-and-drop columns and tasks, WIP limits, quick filters, keyboard shortcuts (C, Cmd+K / Ctrl+K), and slide-over task drawers.
- Scrum & Backlog: Sprint lifecycle management (planning, active, completed), rollover logic for unfinished tasks, and sprint filtering.
- Task Collaboration: Checklists/subtasks with live progress, comment threads, human-readable activity audit logs, and real-time in-app notifications.
- Workspace & Admin: Team-scoped project visibility, executive dashboard KPIs, and a Filament v5 admin panel (/admin).

# Tech Stack

Highlight the modern versions and architectural choices:

- Backend: PHP 8.5, Laravel 13, Filament v5, Fortify, Spatie Permission, Spatie Query Builder.
- Frontend: React 19, TypeScript, Inertia.js v3, Tailwind CSS v4, shadcn/ui, Laravel Wayfinder.
- Quality & Tooling: Laravel Sail (Docker), Pest, Larastan/PHPStan, Laravel Pint, ESLint + Prettier.

# Architecture Highlights

Briefly explain the patterns codified in .clinerules—this is especially helpful for onboarding collaborators or showcasing engineering rigor:

- Action-Driven Backend: Thin controllers delegating to single-responsibility Action classes and JsonResource serializers.
- Type-Safe Routing: End-to-end route typing via Laravel Wayfinder.
- Modular React: Thin page shells backed by custom Inertia hooks (use-*) and domain-grouped UI components.

# Local Setup & Seeded Credentials

Expand your current Sail section into a zero-to-running guide:

- Prerequisites (Docker Desktop, Composer/PHP or Sail alias).
- First-time setup steps (cp .env.example .env, ./vendor/bin/sail up -d, composer install, npm install, key:generate, migrate:fresh --seed, wayfinder:generate).
- Default seeded login credentials (if your DatabaseSeeder creates an admin/demo user) and URLs (http://localhost and http://localhost/admin).

# Development & CI Commands

Keep your existing cheat sheet organized into a clean reference table covering:

- Dev server (sail composer run dev or sail npm run dev).
- Code quality & testing (sail composer ci:fix, ci:check, lint, types:check, test).
- Code generation (sail artisan wayfinder:generate).
