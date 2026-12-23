import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    BookOpen,
    Clock,
    FileText,
    Play,
    ReceiptText,
    SquareKanban,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

type PreviewTabId = 'board' | 'time' | 'invoices' | 'wiki';

const tabs: { id: PreviewTabId; label: string; icon: LucideIcon }[] = [
    { id: 'board', label: 'Board & Sprints', icon: SquareKanban },
    { id: 'time', label: 'Time Tracking', icon: Clock },
    { id: 'invoices', label: 'Client Invoicing', icon: ReceiptText },
    { id: 'wiki', label: 'Team Wiki', icon: BookOpen },
];

type PreviewTask = {
    key: string;
    title: string;
    dot: string;
    badge: string;
    completed?: boolean;
};

const boardColumns: { name: string; dot: string; tasks: PreviewTask[] }[] = [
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

const timeEntries: {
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

const invoices: {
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

const invoiceStatusClasses: Record<string, string> = {
    Paid: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
    Sent: 'border-transparent bg-secondary text-secondary-foreground',
    Draft: 'text-muted-foreground',
};

const wikiPages: { title: string; path: string; updated: string }[] = [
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

function BoardPreview() {
    return (
        <div className="flex flex-col gap-3">
            <div className="flex items-center gap-2 rounded-lg border bg-muted/40 px-3 py-2">
                <span className="size-2 rounded-full bg-emerald-500" />
                <p className="text-xs font-semibold">
                    Sprint 14 · Core billing
                </p>
                <p className="hidden text-xs text-muted-foreground sm:block">
                    · 12 tasks · ends in 6 days
                </p>
                <Badge variant="outline" className="ml-auto text-xs">
                    Active sprint
                </Badge>
            </div>
            <div className="grid gap-3 sm:grid-cols-3">
                {boardColumns.map((column) => (
                    <div
                        key={column.name}
                        className="flex flex-col gap-2 rounded-lg bg-muted/40 p-2.5"
                    >
                        <div className="flex items-center gap-1.5 px-0.5">
                            <span
                                className={cn(
                                    'size-2 rounded-full',
                                    column.dot,
                                )}
                            />
                            <p className="text-xs font-medium">{column.name}</p>
                            <span className="ml-auto font-mono text-xs text-muted-foreground">
                                {column.tasks.length}
                            </span>
                        </div>
                        {column.tasks.map((task) => (
                            <div
                                key={task.key}
                                className="rounded-md border bg-card p-2.5 shadow-xs"
                            >
                                <div className="flex items-center gap-1.5">
                                    <span
                                        className={cn(
                                            'size-2 rounded-full',
                                            task.dot,
                                        )}
                                    />
                                    <span className="font-mono text-xs text-muted-foreground">
                                        {task.key}
                                    </span>
                                </div>
                                <p
                                    className={cn(
                                        'mt-1 line-clamp-2 text-xs font-medium',
                                        task.completed &&
                                            'text-muted-foreground line-through',
                                    )}
                                >
                                    {task.title}
                                </p>
                                <Badge
                                    variant="outline"
                                    className="mt-1.5 text-[10px]"
                                >
                                    {task.badge}
                                </Badge>
                            </div>
                        ))}
                    </div>
                ))}
            </div>
        </div>
    );
}

function TimePreview() {
    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between rounded-lg border bg-muted/40 px-3 py-2">
                <p className="text-xs font-semibold">Today · 4h 20m tracked</p>
                <Badge variant="outline" className="text-xs">
                    3 entries
                </Badge>
            </div>
            {timeEntries.map((entry) => (
                <div
                    key={entry.note}
                    className="flex items-center gap-3 rounded-md border bg-card p-2.5 shadow-xs"
                >
                    {entry.running ? (
                        <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-emerald-500/10">
                            <Play className="size-3 fill-current text-emerald-600 dark:text-emerald-400" />
                        </span>
                    ) : (
                        <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted">
                            <Clock className="size-3 text-muted-foreground" />
                        </span>
                    )}
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-xs font-medium">
                            {entry.note}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                            {entry.project}
                            {entry.task !== null && (
                                <span className="ml-1.5 font-mono">
                                    {entry.task}
                                </span>
                            )}
                        </p>
                    </div>
                    <span className="shrink-0 font-mono text-xs text-muted-foreground">
                        {entry.duration}
                    </span>
                </div>
            ))}
        </div>
    );
}
function InvoicesPreview() {
    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between rounded-lg border bg-muted/40 px-3 py-2">
                <p className="text-xs font-semibold">October billing</p>
                <p className="font-mono text-xs text-muted-foreground">
                    $7,950.50 total
                </p>
            </div>
            {invoices.map((invoice) => (
                <div
                    key={invoice.number}
                    className="flex items-center gap-3 rounded-md border bg-card p-2.5 shadow-xs"
                >
                    <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted">
                        <FileText className="size-3 text-muted-foreground" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-xs font-medium">
                            <span className="font-mono text-muted-foreground">
                                {invoice.number}
                            </span>
                            <span className="mx-1.5 text-muted-foreground">
                                ·
                            </span>
                            {invoice.client}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                            {invoice.project}
                        </p>
                    </div>
                    <span className="shrink-0 font-mono text-xs font-medium">
                        {invoice.amount}
                    </span>
                    <Badge
                        variant="outline"
                        className={cn(
                            'shrink-0 text-[10px]',
                            invoiceStatusClasses[invoice.status],
                        )}
                    >
                        {invoice.status}
                    </Badge>
                </div>
            ))}
        </div>
    );
}

function WikiPreview() {
    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between rounded-lg border bg-muted/40 px-3 py-2">
                <p className="text-xs font-semibold">Team knowledge base</p>
                <Badge variant="outline" className="text-xs">
                    48 pages
                </Badge>
            </div>
            {wikiPages.map((page) => (
                <div
                    key={page.title}
                    className="flex items-center gap-3 rounded-md border bg-card p-2.5 shadow-xs"
                >
                    <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted">
                        <BookOpen className="size-3 text-muted-foreground" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-xs font-medium">
                            {page.title}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                            {page.path}
                        </p>
                    </div>
                    <span className="shrink-0 text-xs text-muted-foreground">
                        {page.updated}
                    </span>
                </div>
            ))}
        </div>
    );
}

const previewBodies: Record<PreviewTabId, () => ReactNode> = {
    board: BoardPreview,
    time: TimePreview,
    invoices: InvoicesPreview,
    wiki: WikiPreview,
};

/**
 * Interactive tabbed product preview shown on the welcome page. Each tab
 * mirrors the real workspace UI (kanban columns, time entries, invoices,
 * wiki pages) with static data so the marketing page stays theme-aware.
 */
export function WorkspacePreview() {
    const [activeTab, setActiveTab] = useState<PreviewTabId>('board');
    const ActivePreview = previewBodies[activeTab];

    return (
        <div className="rounded-xl border bg-card p-4 shadow-sm sm:p-5">
            <div
                role="tablist"
                aria-label="Workspace preview"
                className="flex flex-wrap gap-1 rounded-lg bg-muted/40 p-1"
            >
                {tabs.map(({ id, label, icon: Icon }) => (
                    <button
                        key={id}
                        type="button"
                        role="tab"
                        aria-selected={activeTab === id}
                        onClick={() => setActiveTab(id)}
                        className={cn(
                            'inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors',
                            activeTab === id
                                ? 'bg-card text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        <Icon className="size-3.5" />
                        {label}
                    </button>
                ))}
            </div>
            <div role="tabpanel" className="mt-4">
                <ActivePreview />
            </div>
        </div>
    );
}
