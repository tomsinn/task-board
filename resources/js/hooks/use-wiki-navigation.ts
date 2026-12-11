import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import WikiPageController from '@/actions/App/Http/Controllers/WikiPageController';
import type { WikiIndexPageProps, WikiPage } from '@/types/wiki';

export type UseWikiNavigationReturn = {
    activeTeamId: number | null;
    selectTeam: (teamId: number) => void;
    selectPage: (page: Pick<WikiPage, 'id' | 'slug'>) => void;
};

/**
 * Owns wiki team/page selection: switching teams drops the selected page so
 * the server falls back to that team's pinned or first page, while selecting
 * a page keeps the current team in the query string.
 */
export function useWikiNavigation(): UseWikiNavigationReturn {
    const { activeTeamId } = usePage<WikiIndexPageProps>().props;

    const visit = useCallback(
        (query: { team_id?: number; page?: string }): void => {
            router.get(
                WikiPageController.index.url({ query }),
                {},
                { preserveState: true, preserveScroll: true },
            );
        },
        [],
    );

    const selectTeam = useCallback(
        (teamId: number): void => {
            visit({ team_id: teamId });
        },
        [visit],
    );

    const selectPage = useCallback(
        (page: Pick<WikiPage, 'id' | 'slug'>): void => {
            // router.get replaces the whole query string, so the active team
            // must be carried along when navigating to a page.
            visit(
                activeTeamId !== null
                    ? { team_id: activeTeamId, page: page.slug }
                    : { page: page.slug },
            );
        },
        [activeTeamId, visit],
    );

    return { activeTeamId, selectTeam, selectPage };
}
