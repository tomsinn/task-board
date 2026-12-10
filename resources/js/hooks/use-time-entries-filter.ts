import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import TimeEntryController from '@/actions/App/Http/Controllers/TimeEntryController';
import { shiftWeekStart } from '@/lib/time-tracking';
import type { TimeTrackingPageProps } from '@/types/time-tracking';

export type UseTimeEntriesFilterReturn = {
    weekStart: string;
    weekEnd: string;
    projectId: number | null;
    billable: boolean | null;
    shiftWeek: (days: number) => void;
    setProjectId: (projectId: number | null) => void;
    setBillable: (billable: boolean | null) => void;
    deleteEntry: (entryId: number) => void;
};

type FilterOverrides = {
    weekStart?: string;
    projectId?: number | null;
    billable?: boolean | null;
};

/**
 * Owns the server-side list state for the time tracking overview: the
 * selected week, the project/billable filters, and entry deletion. All
 * changes round-trip through the Inertia router so `TimeEntriesIndexRequest`
 * stays the single source of truth.
 */
export function useTimeEntriesFilter(): UseTimeEntriesFilterReturn {
    const { week_start, week_end, filters } =
        usePage<TimeTrackingPageProps>().props;

    const visit = useCallback(
        (overrides: FilterOverrides): void => {
            const query: Record<string, string> = {
                week_start: overrides.weekStart ?? week_start,
            };

            const projectId =
                overrides.projectId !== undefined
                    ? overrides.projectId
                    : filters.project_id;

            if (projectId !== null) {
                query.project_id = String(projectId);
            }

            const billable =
                overrides.billable !== undefined
                    ? overrides.billable
                    : filters.billable;

            if (billable !== null) {
                query.billable = billable ? '1' : '0';
            }

            router.get(
                TimeEntryController.index.url({ query }),
                {},
                { preserveState: true, preserveScroll: true },
            );
        },
        [week_start, filters],
    );

    const shiftWeek = useCallback(
        (days: number): void => {
            visit({ weekStart: shiftWeekStart(week_start, days) });
        },
        [visit, week_start],
    );

    const setProjectId = useCallback(
        (projectId: number | null): void => {
            visit({ projectId });
        },
        [visit],
    );

    const setBillable = useCallback(
        (billable: boolean | null): void => {
            visit({ billable });
        },
        [visit],
    );

    const deleteEntry = useCallback((entryId: number): void => {
        router.delete(TimeEntryController.destroy.url({ timeEntry: entryId }), {
            preserveScroll: true,
            preserveState: true,
        });
    }, []);

    return {
        weekStart: week_start,
        weekEnd: week_end,
        projectId: filters.project_id,
        billable: filters.billable,
        shiftWeek,
        setProjectId,
        setBillable,
        deleteEntry,
    };
}
