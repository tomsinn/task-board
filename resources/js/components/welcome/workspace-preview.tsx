import { useState } from 'react';
import { BookOpen, Clock, ReceiptText, SquareKanban } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';
import { previewBodies } from './preview-tabs';
import type { PreviewTabId } from './preview-tabs';

const tabs: { id: PreviewTabId; label: string; icon: LucideIcon }[] = [
    { id: 'board', label: 'Board & Sprints', icon: SquareKanban },
    { id: 'time', label: 'Time Tracking', icon: Clock },
    { id: 'invoices', label: 'Client Invoicing', icon: ReceiptText },
    { id: 'wiki', label: 'Team Wiki', icon: BookOpen },
];

/**
 * Interactive tabbed product preview shown on the welcome page. Each
 * tab mirrors the real workspace UI (kanban columns, time entries,
 * invoices, wiki pages) with static data so the marketing page stays
 * theme-aware.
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
