import { ChevronRight, FileText, Pin } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';
import type { WikiPage } from '@/types/wiki';

type Props = {
    page: WikiPage;
    activePageId: number | null;
    onSelect: (page: WikiPage) => void;
};

/**
 * Single recursive row of the wiki page tree: expand/collapse toggle, page
 * icon (custom emoji or the default file icon), title, and a pin indicator.
 */
export function WikiTreeNode({ page, activePageId, onSelect }: Props) {
    const [expanded, setExpanded] = useState(true);
    const hasChildren = page.children.length > 0;
    const isActive = activePageId === page.id;

    return (
        <div>
            <div
                className={cn(
                    'flex items-center gap-0.5 rounded-md pr-1',
                    isActive && 'bg-accent',
                )}
            >
                {hasChildren ? (
                    <button
                        type="button"
                        aria-label={
                            expanded
                                ? `Collapse ${page.title}`
                                : `Expand ${page.title}`
                        }
                        onClick={() => setExpanded((current) => !current)}
                        className="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-accent-foreground"
                    >
                        <ChevronRight
                            className={cn(
                                'size-3.5 transition-transform',
                                expanded && 'rotate-90',
                            )}
                        />
                    </button>
                ) : (
                    <span className="size-6 shrink-0" aria-hidden="true" />
                )}
                <button
                    type="button"
                    onClick={() => onSelect(page)}
                    data-testid={`wiki-tree-node-${page.id}`}
                    className={cn(
                        'flex min-w-0 flex-1 cursor-pointer items-center gap-1.5 rounded-md py-1 pr-1 text-left text-sm transition-colors',
                        isActive
                            ? 'font-medium text-accent-foreground'
                            : 'text-foreground hover:bg-accent/60 hover:text-accent-foreground',
                    )}
                >
                    {page.icon !== null && page.icon !== '' ? (
                        <span
                            className="shrink-0 leading-none"
                            aria-hidden="true"
                        >
                            {page.icon}
                        </span>
                    ) : (
                        <FileText className="size-3.5 shrink-0 text-muted-foreground" />
                    )}
                    <span className="truncate">{page.title}</span>
                    {page.is_pinned && (
                        <Pin
                            className="size-3 shrink-0 text-muted-foreground"
                            aria-label="Pinned"
                        />
                    )}
                </button>
            </div>
            {hasChildren && expanded && (
                <div className="ml-3 border-l pl-1.5">
                    {page.children.map((child) => (
                        <WikiTreeNode
                            key={child.id}
                            page={child}
                            activePageId={activePageId}
                            onSelect={onSelect}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}
