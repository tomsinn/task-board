/**
 * Structured content for the internal application documentation page
 * (/docs). Strongly typed, search-friendly data covering the workspace
 * modules & workflows, keyboard shortcuts & power tips, roles & access
 * control, and the technical architecture & stack.
 */

export type DocsSectionId = 'modules' | 'shortcuts' | 'roles' | 'architecture';

export type DocsSection = {
    id: DocsSectionId;
    title: string;
    description: string;
};

export const docsSections: DocsSection[] = [
    {
        id: 'modules',
        title: 'Core Modules & Workflows',
        description:
            'The building blocks of the workspace, from Kanban delivery to client invoicing.',
    },
    {
        id: 'shortcuts',
        title: 'Keyboard Shortcuts & Power Tips',
        description: 'Move through the workspace without touching the mouse.',
    },
    {
        id: 'roles',
        title: 'Roles & Access Control',
        description:
            'Global Spatie roles combined with team-scoped policy enforcement.',
    },
    {
        id: 'architecture',
        title: 'Technical Architecture & Stack',
        description:
            'How the application is layered, typed, and kept fast and precise.',
    },
];

/** Wayfinder-routed module targets, plus the Filament admin panel. */
export type DocsModuleRouteKey =
    | 'teams'
    | 'board'
    | 'backlog'
    | 'time-entries'
    | 'invoices'
    | 'wiki'
    | 'admin';

export type DocsModule = {
    id: string;
    title: string;
    routeKey: DocsModuleRouteKey;
    routeLabel: string;
    summary: string;
    capabilities: string[];
    keywords: string[];
};

export const docsModules: DocsModule[] = [
    {
        id: 'teams',
        title: 'Workspace Teams',
        routeKey: 'teams',
        routeLabel: '/teams',
        summary:
            'The organizational backbone: team memberships scope projects, tasks, wiki pages, clients, and invoices across the workspace.',
        capabilities: [
            'Team-scoped visibility — projects, epics, tasks, wiki pages, clients, and invoices are limited to the teams you belong to',
            'Member rosters: review and manage the users assigned to each team',
            'Project assignments: attach projects to teams to control who can see and work on them',
            'Spatie-gated management — creating, editing, and deleting teams is restricted to admin roles via TeamPolicy',
        ],
        keywords: [
            'teams',
            'members',
            'roster',
            'access',
            'workspace',
            'projects',
        ],
    },
    {
        id: 'kanban-board',
        title: 'Kanban Board',
        routeKey: 'board',
        routeLabel: 'board/{project?}',
        summary:
            'The day-to-day delivery surface: drag-and-drop columns and tasks per project, with full task context in a slide-over drawer.',
        capabilities: [
            'Drag-and-drop columns and tasks with WIP limits per column',
            'Quick filters (BoardFilterBar) to narrow tasks by assignee, priority, and more',
            'Slide-over TaskDetailSheet with comments, subtask checklists, and activity log',
            'Logged-hour badges and live timer indicators on every TaskCard',
            'Deep-link straight to a task with ?task={id} URLs',
        ],
        keywords: ['board', 'tasks', 'kanban', 'columns', 'wip', 'filters'],
    },
    {
        id: 'sprints-backlog',
        title: 'Sprints & Backlog',
        routeKey: 'backlog',
        routeLabel: 'backlog/{project?}',
        summary:
            'Scrum planning in one place: groom the backlog, run sprints, and keep the board focused on the active sprint.',
        capabilities: [
            'Sprint lifecycle: planning, active, and completed sprints',
            'Single active sprint per project, enforced automatically',
            'Unfinished tasks roll over to the backlog or an upcoming planning sprint on completion',
            'Filter the Kanban board by the active sprint',
        ],
        keywords: ['sprints', 'scrum', 'backlog', 'rollover', 'planning'],
    },
    {
        id: 'time-tracking',
        title: 'Time Tracking',
        routeKey: 'time-entries',
        routeLabel: 'time-entries',
        summary:
            'Capture effort anywhere in the workspace and review it as clean weekly timesheets.',
        capabilities: [
            'Global live timer (HH:MM:SS) in the top bar on any page — max 1 running timer per user',
            'Task-level time logs from the board drawer and the timesheet page',
            'Manual entries with date and optional start time',
            'Billable vs. non-billable flags on every entry',
            'Weekly totals with per-day breakdowns',
        ],
        keywords: ['time', 'timer', 'timesheet', 'billable', 'entries'],
    },
    {
        id: 'client-invoicing',
        title: 'Client Invoicing',
        routeKey: 'invoices',
        routeLabel: 'invoices · clients',
        summary:
            'Turn tracked hours into client money: itemized invoices with exact math, PDF export, and queued email delivery.',
        capabilities: [
            'Convert unbilled billable time entries into itemized invoices',
            'Integer-cent rates and basis-point tax precision — no floating-point drift',
            'Automatic invoice_id linking prevents double-billing hours',
            'Lifecycle: draft → sent → paid → void, returning voided/deleted draft hours to the unbilled pool',
            'Server-rendered PDF export (DomPDF) and queued email dispatch with PDF attachment',
        ],
        keywords: ['invoices', 'clients', 'billing', 'pdf', 'rates', 'cents'],
    },
    {
        id: 'internal-wiki',
        title: 'Internal Wiki',
        routeKey: 'wiki',
        routeLabel: 'wiki',
        summary:
            'A hierarchical team and project knowledge base with a comfortable authoring experience.',
        capabilities: [
            'Nested page tree scoped by team and optional project',
            'Markdown Write/Preview editor with emoji icon picker',
            'Pinned pages and reading-time estimates',
            'Indexed by the Cmd+K / Ctrl+K global search',
        ],
        keywords: ['wiki', 'docs', 'knowledge', 'markdown', 'pages'],
    },
    {
        id: 'collaboration-admin',
        title: 'Collaboration & Admin',
        routeKey: 'admin',
        routeLabel: '/admin',
        summary:
            'The connective tissue: audit trails, notifications, and a full administrative control panel.',
        capabilities: [
            'Automatic task audit trail with human-readable activity logs (TaskObserver)',
            'Checklist subtasks with live progress indicators',
            'In-app notifications that deep-link to the relevant task drawer',
            'Filament v5 admin panel for users, roles, teams, projects, and every domain entity',
        ],
        keywords: ['admin', 'filament', 'audit', 'notifications', 'subtasks'],
    },
];

export type DocsShortcut = {
    id: string;
    keys: string[];
    title: string;
    description: string;
    scope: string;
};

export const docsShortcuts: DocsShortcut[] = [
    {
        id: 'global-search',
        keys: ['Cmd', 'K'],
        title: 'Global Search',
        description:
            'Open the command palette to search tasks, projects, epics, and wiki pages across all visible teams. Ctrl+K works identically on Windows and Linux.',
        scope: 'Every page',
    },
    {
        id: 'quick-create-task',
        keys: ['C'],
        title: 'Quick Task Creation',
        description:
            'Press C on the Kanban board to open the create-task sheet instantly (ignored while typing in an input).',
        scope: 'Kanban board',
    },
    {
        id: 'task-deep-link',
        keys: ['?task={id}'],
        title: 'Task Deep Links',
        description:
            'Share or bookmark a board URL with ?task={id} appended to open the TaskDetailSheet drawer for that task directly.',
        scope: 'Kanban board',
    },
];
export type DocsRoleName =
    | 'super-admin'
    | 'admin'
    | 'editor'
    | 'member'
    | 'viewer';

export type DocsRole = {
    name: DocsRoleName;
    summary: string;
};

export const docsRoles: DocsRole[] = [
    {
        name: 'super-admin',
        summary:
            'Unrestricted access to every workspace, panel, and setting via admin role checks in policies.',
    },
    {
        name: 'admin',
        summary:
            'Grants every seeded permission and bypasses team-scoped visibility scopes.',
    },
    {
        name: 'editor',
        summary:
            'Full delivery access: tasks, boards, sprints, time entries, wiki, clients, and invoices — scoped to their teams.',
    },
    {
        name: 'member',
        summary:
            'Day-to-day contributor: tasks, boards, sprints, own time entries, and wiki — no client or invoice management.',
    },
    {
        name: 'viewer',
        summary: 'Read-only access to projects, epics, tasks, and wiki pages.',
    },
];

export type DocsRoleCapability = {
    capability: string;
    allowedRoles: DocsRoleName[];
};

/**
 * Capability matrix mirroring the seeded RoleSeeder permissions and the
 * policy-level admin bypasses (ChecksWorkspaceAccess::isAdmin()).
 */
export const docsRoleCapabilities: DocsRoleCapability[] = [
    {
        capability: 'Admin panel & user management',
        allowedRoles: ['super-admin', 'admin'],
    },
    {
        capability: 'Create, edit & delete teams',
        allowedRoles: ['super-admin', 'admin'],
    },
    {
        capability: 'Manage clients & invoices',
        allowedRoles: ['super-admin', 'admin', 'editor'],
    },
    {
        capability: 'Create, update & delete tasks',
        allowedRoles: ['super-admin', 'admin', 'editor', 'member'],
    },
    {
        capability: 'Manage board columns & sprints',
        allowedRoles: ['super-admin', 'admin', 'editor', 'member'],
    },
    {
        capability: 'Track & edit time entries',
        allowedRoles: ['super-admin', 'admin', 'editor', 'member'],
    },
    {
        capability: 'Create & edit wiki pages',
        allowedRoles: ['super-admin', 'admin', 'editor', 'member'],
    },
    {
        capability: 'View team rosters & membership',
        allowedRoles: ['super-admin', 'admin', 'editor', 'member', 'viewer'],
    },
    {
        capability: 'View projects, epics & tasks',
        allowedRoles: ['super-admin', 'admin', 'editor', 'member', 'viewer'],
    },
];
export type DocsStackCategory = {
    id: string;
    title: string;
    items: string[];
};

export const docsStackCategories: DocsStackCategory[] = [
    {
        id: 'backend',
        title: 'Backend',
        items: [
            'PHP 8.5 with strict typing',
            'Laravel 13',
            'Laravel Fortify authentication',
            'Filament v5 admin panel',
            'Spatie Permission (global roles)',
            'Spatie Query Builder',
            'Laravel DomPDF',
        ],
    },
    {
        id: 'frontend',
        title: 'Frontend',
        items: [
            'React 19 + TypeScript',
            'Inertia.js v3',
            'Tailwind CSS v4',
            'shadcn/ui components',
            'Laravel Wayfinder type-safe routes',
            'lucide-react icons',
        ],
    },
    {
        id: 'infrastructure',
        title: 'Data & Infrastructure',
        items: [
            'MySQL via Laravel Sail (Docker)',
            'Redis caching & sessions',
            'Background queue workers (queued invoice emails)',
            'Mailpit for local email capture',
        ],
    },
    {
        id: 'quality',
        title: 'Quality & Testing',
        items: [
            'Pest v4 — Unit, Feature & Browser (Playwright)',
            'Larastan / PHPStan static analysis',
            'Laravel Pint & ESLint / Prettier formatting',
            'Wayfinder end-to-end typed routing',
        ],
    },
];

export type DocsArchitecturePrinciple = {
    title: string;
    description: string;
};

export const docsArchitecturePrinciples: DocsArchitecturePrinciple[] = [
    {
        title: 'Thin controllers, single-responsibility actions',
        description:
            'Controllers only authorize and validate; all business logic and prop assembly live in dedicated app/Actions/<Domain> classes.',
    },
    {
        title: 'Policy-driven access control',
        description:
            'Policies combine Spatie permissions with team/project membership via ChecksWorkspaceAccess, mirrored on the frontend by usePermission().',
    },
    {
        title: 'Explicit Inertia serialization',
        description:
            'Every model sent to Inertia passes through an app/Http/Resources class with eager-loaded relations — no raw models, no N+1 queries.',
    },
    {
        title: 'Integer-cent financial math',
        description:
            'All monetary amounts are stored as integer cents and tax rates as basis points, eliminating floating-point rounding drift on invoices.',
    },
    {
        title: 'Background queues',
        description:
            'Heavy work like invoice email dispatch (InvoiceMail with PDF attachment) runs on queued jobs, keeping requests fast.',
    },
]; /** Runtime metadata passed by DocsController to the Inertia page. */
export type DocsPageProps = {
    runtime: {
        phpVersion: string;
        laravelVersion: string;
    };
};

/**
 * Return true when the query (empty or whitespace-only matches everything)
 * is contained in the joined haystack of the given text fields.
 */
export function docsQueryMatches(query: string, ...fields: string[]): boolean {
    const normalized = query.trim().toLowerCase();

    if (normalized === '') {
        return true;
    }

    return fields.join(' ').toLowerCase().includes(normalized);
}

/** Filter docs modules by the live search query. */
export function filterDocsModules(
    modules: DocsModule[],
    query: string,
): DocsModule[] {
    return modules.filter((module) =>
        docsQueryMatches(
            query,
            module.title,
            module.summary,
            module.routeLabel,
            ...module.capabilities,
            ...module.keywords,
        ),
    );
}

/** Filter keyboard shortcuts & power tips by the live search query. */
export function filterDocsShortcuts(
    shortcuts: DocsShortcut[],
    query: string,
): DocsShortcut[] {
    return shortcuts.filter((shortcut) =>
        docsQueryMatches(
            query,
            shortcut.title,
            shortcut.description,
            shortcut.scope,
            ...shortcut.keys,
        ),
    );
}

/** Filter role summaries by the live search query. */
export function filterDocsRoles(roles: DocsRole[], query: string): DocsRole[] {
    return roles.filter((role) =>
        docsQueryMatches(query, role.name, role.summary),
    );
}

/** Filter the role capability matrix by the live search query. */
export function filterDocsRoleCapabilities(
    capabilities: DocsRoleCapability[],
    query: string,
): DocsRoleCapability[] {
    return capabilities.filter((capability) =>
        docsQueryMatches(
            query,
            capability.capability,
            ...capability.allowedRoles,
        ),
    );
}

/** Filter tech stack categories by the live search query. */
export function filterDocsStackCategories(
    categories: DocsStackCategory[],
    query: string,
): DocsStackCategory[] {
    return categories.filter((category) =>
        docsQueryMatches(query, category.title, ...category.items),
    );
}

/** Filter architecture principles by the live search query. */
export function filterDocsArchitecturePrinciples(
    principles: DocsArchitecturePrinciple[],
    query: string,
): DocsArchitecturePrinciple[] {
    return principles.filter((principle) =>
        docsQueryMatches(query, principle.title, principle.description),
    );
}
