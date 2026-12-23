/**
 * The four static preview bodies rendered inside WorkspacePreview's
 * tab panel. Each mirrors the real workspace UI (kanban columns, time
 * entries, invoices, wiki pages) with static data.
 */
import type { ReactNode } from 'react';
import { BookOpen, Clock, FileText, Play } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { PreviewTaskCard } from './preview-task-card';
import {
    boardColumns,
    invoiceStatusClasses,
    invoices,
    timeEntries,
    wikiPages,
} from '@/lib/welcome-preview-data';

export type PreviewTabId = 'board' | 'time' | 'invoices' | 'wiki';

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
                            <PreviewTaskCard key={task.key} task={task} />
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

export const previewBodies: Record<PreviewTabId, () => ReactNode> = {
    board: BoardPreview,
    time: TimePreview,
    invoices: InvoicesPreview,
    wiki: WikiPreview,
};
