import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import SearchController from '@/actions/App/Http/Controllers/SearchController';
import boardRoutes from '@/routes/board';
import type { GlobalSearchResults, GlobalSearchWiki } from '@/types';

const MIN_QUERY_LENGTH = 2;

const DEBOUNCE_MS = 200;

const EMPTY_RESULTS: GlobalSearchResults = {
    projects: [],
    epics: [],
    tasks: [],
    wiki: [],
};

export type UseGlobalSearchReturn = {
    open: boolean;
    setOpen: (open: boolean) => void;
    query: string;
    setQuery: (query: string) => void;
    results: GlobalSearchResults;
    isSearching: boolean;
    selectResult: (projectId: number) => void;
    selectWikiResult: (page: GlobalSearchWiki) => void;
};

/**
 * Owns the global search command palette state: a Cmd/Ctrl+K keydown toggle,
 * a debounced fetch of the matching projects/epics/tasks/wiki pages, and
 * navigation to a selected result (board for project-scoped results, wiki
 * page view for wiki results). Closing the palette resets the query and
 * results.
 */
export function useGlobalSearch(): UseGlobalSearchReturn {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<GlobalSearchResults>(EMPTY_RESULTS);
    const [isSearching, setIsSearching] = useState(false);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent): void => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setOpen((current) => !current);
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, []);

    useEffect(() => {
        const trimmed = query.trim();

        if (!open || trimmed.length < MIN_QUERY_LENGTH) {
            setResults(EMPTY_RESULTS);
            setIsSearching(false);

            return;
        }

        const controller = new AbortController();

        setIsSearching(true);

        const timeout = window.setTimeout(() => {
            fetch(
                SearchController.url({
                    query: { q: trimmed },
                }),
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            )
                .then((response) => response.json())
                .then((data: GlobalSearchResults) => {
                    setResults(data);
                    setIsSearching(false);
                })
                .catch(() => {
                    // Aborted by a newer query or an unmount; ignore.
                    setIsSearching(false);
                });
        }, DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [open, query]);

    useEffect(() => {
        if (!open) {
            setQuery('');
            setResults(EMPTY_RESULTS);
            setIsSearching(false);
        }
    }, [open]);

    const selectResult = useCallback((projectId: number): void => {
        setOpen(false);
        router.visit(boardRoutes.show.url({ project: projectId }));
    }, []);

    const selectWikiResult = useCallback((page: GlobalSearchWiki): void => {
        setOpen(false);
        router.visit(page.url);
    }, []);

    return {
        open,
        setOpen,
        query,
        setQuery,
        results,
        isSearching,
        selectResult,
        selectWikiResult,
    };
}
