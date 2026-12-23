import {
    BookOpen,
    Clock,
    ReceiptText,
    Search,
    ShieldCheck,
    SquareKanban,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

const capabilities: { icon: LucideIcon; title: string; description: string }[] =
    [
        {
            icon: SquareKanban,
            title: 'Kanban & Sprints',
            description:
                'Drag-and-drop boards with epics, subtasks, priorities, and sprint planning that keeps the backlog honest.',
        },
        {
            icon: Clock,
            title: 'Time Tracking',
            description:
                'A global running timer, manual entries, and per-task totals so every hour of billable work is accounted for.',
        },
        {
            icon: ReceiptText,
            title: 'Client Invoicing & PDF Export',
            description:
                'Turn unbilled time entries into client invoices with taxes, PDF download, and one-click email dispatch.',
        },
        {
            icon: BookOpen,
            title: 'Team Wiki',
            description:
                'Nested documentation pages per team and project, from onboarding guides to sprint planning notes.',
        },
        {
            icon: Search,
            title: 'Global Search & Notifications',
            description:
                'Find tasks, wiki pages, and clients instantly with the Cmd+K command palette, plus real-time notifications.',
        },
        {
            icon: ShieldCheck,
            title: 'Role-Based Team Permissions',
            description:
                'Granular roles from viewer to admin with per-team access controls enforced by server-side policies.',
        },
    ];

/**
 * Six-card capability overview for the welcome page, matching the
 * rounded-xl border bg-card aesthetic used across the board UI.
 */
export function CapabilitiesGrid() {
    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {capabilities.map(({ icon: Icon, title, description }) => (
                <div
                    key={title}
                    className="rounded-xl border bg-card p-5 shadow-xs transition-colors hover:bg-accent/40"
                >
                    <div className="flex size-9 items-center justify-center rounded-lg bg-muted/60">
                        <Icon className="size-4.5 text-foreground/80" />
                    </div>
                    <h3 className="mt-3 text-sm font-semibold">{title}</h3>
                    <p className="mt-1.5 text-sm leading-relaxed text-muted-foreground">
                        {description}
                    </p>
                </div>
            ))}
        </div>
    );
}
