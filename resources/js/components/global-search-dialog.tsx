import { BookOpen, FileText, Folder, Search, SquareKanban } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useGlobalSearch } from '@/hooks/use-global-search';

const MIN_QUERY_LENGTH = 2;

type Props = {
    /**
     * 'sidebar' renders a full-width trigger button with a Cmd+K hint,
     * 'header' renders a compact icon-only trigger button.
     */
    variant?: 'sidebar' | 'header';
};

const resultRowClassName =
    'flex w-full cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-left text-sm transition-colors hover:bg-accent hover:text-accent-foreground';

function GroupLabel({ children }: { children: string }) {
    return (
        <p className="px-2 py-1.5 text-xs font-medium text-muted-foreground">
            {children}
        </p>
    );
}

/**
 * Global search command palette: opens on Cmd/Ctrl+K (or the trigger button)
 * and shows matching projects, epics, tasks, and wiki pages across everything
 * visible to the user. Selecting a result visits the matching board or wiki
 * page.
 */
export function GlobalSearchDialog({ variant = 'sidebar' }: Props) {
    const {
        open,
        setOpen,
        query,
        setQuery,
        results,
        isSearching,
        selectResult,
        selectWikiResult,
    } = useGlobalSearch();

    const trimmed = query.trim();
    const hasQuery = trimmed.length >= MIN_QUERY_LENGTH;
    const totalResults =
        results.projects.length +
        results.epics.length +
        results.tasks.length +
        results.wiki.length;

    return (
        <>
            {variant === 'header' ? (
                <Button
                    variant="ghost"
                    size="icon"
                    className="group h-9 w-9 cursor-pointer"
                    onClick={() => setOpen(true)}
                >
                    <Search className="!size-5 opacity-80 group-hover:opacity-100" />
                    <span className="sr-only">Search</span>
                </Button>
            ) : (
                <Button
                    variant="outline"
                    className="h-9 w-56 cursor-pointer justify-start rounded-md border-sidebar-border/70 bg-transparent px-3 text-sm font-normal text-muted-foreground shadow-none hover:bg-accent hover:text-accent-foreground"
                    onClick={() => setOpen(true)}
                >
                    <Search className="mr-2 size-4 opacity-70" />
                    Search&hellip;
                    <kbd className="pointer-events-none ml-auto inline-flex h-5 items-center gap-0.5 rounded border bg-muted px-1.5 font-mono text-[10px] font-medium text-muted-foreground select-none">
                        &#8984;K
                    </kbd>
                </Button>
            )}

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="top-[15%] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-xl">
                    <DialogTitle className="sr-only">Search</DialogTitle>
                    <DialogDescription className="sr-only">
                        Search projects, epics, tasks, and wiki pages across
                        everything visible to you.
                    </DialogDescription>
                    <div className="flex items-center gap-2 border-b px-4">
                        <Search className="size-4 shrink-0 text-muted-foreground" />
                        <Input
                            autoFocus
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Search projects, epics, tasks, wiki…"
                            className="border-0 shadow-none focus-visible:ring-0 focus-visible:ring-offset-0"
                        />
                        {isSearching && hasQuery && (
                            <Spinner className="size-4 shrink-0 text-muted-foreground" />
                        )}
                    </div>

                    <div className="max-h-96 overflow-y-auto p-2">
                        {!hasQuery ? (
                            <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                                Type at least {MIN_QUERY_LENGTH} characters to
                                search.
                            </p>
                        ) : totalResults === 0 ? (
                            <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                                {isSearching
                                    ? 'Searching…'
                                    : `No results for "${trimmed}"`}
                            </p>
                        ) : (
                            <div className="space-y-3">
                                {results.projects.length > 0 && (
                                    <div>
                                        <GroupLabel>Projects</GroupLabel>
                                        {results.projects.map((project) => (
                                            <button
                                                key={project.id}
                                                type="button"
                                                className={resultRowClassName}
                                                onClick={() =>
                                                    selectResult(project.id)
                                                }
                                            >
                                                <Folder className="size-4 shrink-0 text-muted-foreground" />
                                                <span className="flex-1 truncate">
                                                    {project.name}
                                                </span>
                                                <Badge
                                                    variant="secondary"
                                                    className="font-mono text-[10px]"
                                                >
                                                    {project.key}
                                                </Badge>
                                            </button>
                                        ))}
                                    </div>
                                )}

                                {results.epics.length > 0 && (
                                    <div>
                                        <GroupLabel>Epics</GroupLabel>
                                        {results.epics.map((epic) => (
                                            <button
                                                key={epic.id}
                                                type="button"
                                                className={resultRowClassName}
                                                onClick={() =>
                                                    selectResult(
                                                        epic.project_id,
                                                    )
                                                }
                                            >
                                                <BookOpen className="size-4 shrink-0 text-muted-foreground" />
                                                <span className="flex-1 truncate">
                                                    {epic.name}
                                                </span>
                                                <span className="shrink-0 text-xs text-muted-foreground">
                                                    {epic.project_name}
                                                </span>
                                                <Badge
                                                    variant="secondary"
                                                    className="font-mono text-[10px]"
                                                >
                                                    {epic.project_key}
                                                </Badge>
                                            </button>
                                        ))}
                                    </div>
                                )}

                                {results.tasks.length > 0 && (
                                    <div>
                                        <GroupLabel>Tasks</GroupLabel>
                                        {results.tasks.map((task) => (
                                            <button
                                                key={task.id}
                                                type="button"
                                                className={resultRowClassName}
                                                onClick={() =>
                                                    selectResult(
                                                        task.project_id,
                                                    )
                                                }
                                            >
                                                <SquareKanban className="size-4 shrink-0 text-muted-foreground" />
                                                <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                                    {task.key}
                                                </span>
                                                <span className="flex-1 truncate">
                                                    {task.title}
                                                </span>
                                                {task.column_name !== null && (
                                                    <span className="shrink-0 text-xs text-muted-foreground">
                                                        {task.column_name}
                                                    </span>
                                                )}
                                                <Badge
                                                    variant="secondary"
                                                    className="font-mono text-[10px]"
                                                >
                                                    {task.project_key}
                                                </Badge>
                                            </button>
                                        ))}
                                    </div>
                                )}
                                {results.wiki.length > 0 && (
                                    <div>
                                        <GroupLabel>Wiki</GroupLabel>
                                        {results.wiki.map((page) => (
                                            <button
                                                key={page.id}
                                                type="button"
                                                className={resultRowClassName}
                                                onClick={() =>
                                                    selectWikiResult(page)
                                                }
                                            >
                                                <FileText className="size-4 shrink-0 text-muted-foreground" />
                                                <span className="flex-1 truncate">
                                                    {page.title}
                                                </span>
                                                <span className="shrink-0 text-xs text-muted-foreground">
                                                    {page.team_name}
                                                </span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
