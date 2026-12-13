import { Clock, FilePlus2, Pencil, Pin, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { WikiMarkdownRenderer } from '@/components/wiki/wiki-markdown-renderer';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    estimateReadingTimeMinutes,
    findWikiBreadcrumbTrail,
} from '@/lib/wiki';
import { usePermission } from '@/hooks/use-permission';
import type { WikiPage } from '@/types/wiki';

type Props = {
    page: WikiPage;
    tree: WikiPage[];
    onEdit: () => void;
    onDelete: () => void;
    onSelectPage: (page: Pick<WikiPage, 'id' | 'slug'>) => void;
    onCreateSubpage: () => void;
};

function formatDate(value: string | null): string | null {
    if (value === null) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? null
        : date.toLocaleDateString(undefined, {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
          });
}

/**
 * Read-only wiki page view: breadcrumb trail, title/meta header with edit,
 * subpage and delete actions, and the rendered markdown content.
 */
export function WikiPageViewer({
    page,
    tree,
    onEdit,
    onDelete,
    onSelectPage,
    onCreateSubpage,
}: Props) {
    const { can } = usePermission();
    const trail = findWikiBreadcrumbTrail(tree, page.id);
    const readingTime = estimateReadingTimeMinutes(page.content);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const updatedLabel = formatDate(page.updated_at ?? page.created_at);
    const editedBySomeoneElse =
        page.updated_by !== null &&
        (page.author === null || page.updated_by.id !== page.author.id);

    return (
        <div className="flex h-full flex-col gap-4 overflow-y-auto rounded-xl border bg-card p-6">
            {trail.length > 1 && (
                <nav
                    aria-label="Wiki breadcrumb"
                    className="flex flex-wrap items-center gap-1 text-xs text-muted-foreground"
                >
                    {trail.map((crumb, index) => (
                        <span
                            key={crumb.id}
                            className="flex items-center gap-1"
                        >
                            {index > 0 && <span aria-hidden="true">/</span>}
                            <button
                                type="button"
                                className="cursor-pointer hover:text-foreground hover:underline"
                                onClick={() => onSelectPage(crumb)}
                            >
                                {crumb.title}
                            </button>
                        </span>
                    ))}
                </nav>
            )}

            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <h1 className="flex items-center gap-2 text-xl font-semibold tracking-tight">
                        {page.icon !== null && page.icon !== '' && (
                            <span aria-hidden="true">{page.icon}</span>
                        )}
                        <span className="truncate">{page.title}</span>
                    </h1>
                    <div className="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                        {page.is_pinned && (
                            <Badge variant="secondary">
                                <Pin className="mr-1 size-3" />
                                Pinned
                            </Badge>
                        )}
                        {page.project !== null && (
                            <Badge variant="outline">{page.project.key}</Badge>
                        )}
                        {page.author !== null && (
                            <span>by {page.author.name}</span>
                        )}
                        {editedBySomeoneElse && (
                            <span>edited by {page.updated_by?.name}</span>
                        )}
                        {updatedLabel !== null && (
                            <span>Updated {updatedLabel}</span>
                        )}
                        <span className="flex items-center gap-1">
                            <Clock className="size-3" aria-hidden="true" />
                            {readingTime} min read
                        </span>
                    </div>
                </div>

                <div className="flex shrink-0 items-center gap-2">
                    {can('wiki.create') && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={onCreateSubpage}
                            data-testid="wiki-subpage-button"
                        >
                            <FilePlus2 className="size-4" />
                            Subpage
                        </Button>
                    )}
                    {can('wiki.update') && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={onEdit}
                            data-testid="wiki-edit-button"
                        >
                            <Pencil className="size-4" />
                            Edit
                        </Button>
                    )}
                    {can('wiki.delete') && (
                        <Dialog
                            open={confirmOpen}
                            onOpenChange={setConfirmOpen}
                        >
                            <DialogTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8 text-destructive hover:text-destructive"
                                    aria-label={`Delete ${page.title}`}
                                    data-testid="wiki-delete-button"
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogTitle>
                                    Delete &ldquo;{page.title}&rdquo;?
                                </DialogTitle>
                                <DialogDescription>
                                    The page will be permanently deleted. Child
                                    pages are moved up to this page&rsquo;s
                                    parent.
                                </DialogDescription>
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button variant="secondary">
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        variant="destructive"
                                        data-testid="confirm-wiki-delete"
                                        onClick={() => {
                                            setConfirmOpen(false);
                                            onDelete();
                                        }}
                                    >
                                        Delete page
                                    </Button>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    )}
                </div>
            </div>

            {page.content !== null && page.content.trim() !== '' ? (
                <WikiMarkdownRenderer content={page.content} />
            ) : (
                <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                    This page has no content yet. Use Edit to write the first
                    version.
                </p>
            )}
        </div>
    );
}
