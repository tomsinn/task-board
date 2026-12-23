/**
 * Static demo data for the workspace preview tabs on the welcome
 * page. Mirrors the real workspace UI shapes (board columns, time
 * entries, invoices, wiki pages) so the marketing page stays
 * theme-aware without additional props.
 */

export type PreviewTask = {
    key: string;
    title: string;
    dot: string;
    badge: string;
    completed?: boolean;
};

export const boardColumns: {
    name: string;
    dot: string;
    tasks: PreviewTask[];
}[] = [
    {
        name: 'To Do',
        dot: 'bg-sky-500',
        tasks: [
            {
                key: 'PRJ-112',
                title: 'Draft onboarding email sequence',
                dot: 'bg-violet-500',
                badge: 'Medium',
            },
            {
                key: 'PRJ-118',
                title: 'Audit client contract templates',
                dot: 'bg-amber-500',
                badge: 'High',
            },
        ],
    },
    {
        name: 'In Progress',
        dot: 'bg-amber-500',
        tasks: [
            {
                key: 'PRJ-104',
                title: 'Ship invoice PDF export',
                dot: 'bg-sky-500',
                badge: 'High',
            },
            {
                key: 'PRJ-107',
                title: 'Sprint 14 scope grooming',
                dot: 'bg-emerald-500',
                badge: 'Low',
            },
        ],
    },
    {
        name: 'Done',
        dot: 'bg-emerald-500',
        tasks: [
            {
                key: 'PRJ-098',
                title: 'Global search command palette',
                dot: 'bg-violet-500',
                badge: 'Medium',
                completed: true,
            },
        ],
    },
];

export const timeEntries: {
    project: string;
    task: string | null;
    note: string;
    duration: string;
    running: boolean;
}[] = [
    {
        project: 'Platform Redesign',
        task: 'PRJ-104',
        note: 'Invoice PDF layout polish',
        duration: '2h 40m',
        running: false,
    },
    {
        project: 'Platform Redesign',
        task: 'PRJ-107',
        note: 'Sprint planning session',
        duration: '1h 05m',
        running: false,
    },
    {
        project: 'Mobile App',
        task: null,
        note: 'Daily standup & triage',
        duration: '0h 35m',
        running: true,
    },
];

export const invoices: {
    number: string;
    client: string;
    project: string;
    amount: string;
    status: 'Paid' | 'Sent' | 'Draft';
}[] = [
    {
        number: 'INV-2041',
        client: 'Acme Corp',
        project: 'Platform Redesign',
        amount: '$4,820.00',
        status: 'Paid',
    },
    {
        number: 'INV-2042',
        client: 'Northwind Ltd',
        project: 'Mobile App',
        amount: '$2,150.00',
        status: 'Sent',
    },
    {
        number: 'INV-2043',
        client: 'Acme Corp',
        project: 'Platform Redesign',
        amount: '$980.50',
        status: 'Draft',
    },
];

export const invoiceStatusClasses: Record<string, string> = {
    Paid: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
    Sent: 'border-transparent bg-secondary text-secondary-foreground',
    Draft: 'text-muted-foreground',
};

export const wikiPages: { title: string; path: string; updated: string }[] = [
    {
        title: 'Engineering onboarding',
        path: 'Handbook / Engineering',
        updated: 'Updated 2h ago',
    },
    {
        title: 'Sprint 14 planning notes',
        path: 'Sprints',
        updated: 'Updated yesterday',
    },
    {
        title: 'Invoicing & billing policy',
        path: 'Operations / Finance',
        updated: 'Updated 3d ago',
    },
];
