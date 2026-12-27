import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import { currentWeekStart, shiftWeekStart } from '@/lib/time-tracking';
import type { InvoiceStatus, InvoicingIndexProps } from '@/types/invoicing';

export type UseInvoicingFilterReturn = {
    status: InvoiceStatus | null;
    setStatus: (status: InvoiceStatus | null) => void;
    weekStart: string | null;
    shiftWeek: (days: number) => void;
    toggleCurrentWeek: () => void;
};

type FilterOverrides = {
    status?: InvoiceStatus | null;
    week?: string | null;
};

/**
 * Owns the server-side invoice list state for the invoicing overview. The
 * status and week filters round-trip through the Inertia router so
 * `InvoicesIndexRequest` stays the single source of truth.
 */
export function useInvoicingFilter(): UseInvoicingFilterReturn {
    const { week_start, filters } = usePage<InvoicingIndexProps>().props;

    const visit = useCallback(
        (overrides: FilterOverrides, replace = false): void => {
            const query: Record<string, string> = {};

            if (filters.team_id !== null) {
                query.team_id = String(filters.team_id);
            }

            const status =
                overrides.status !== undefined
                    ? overrides.status
                    : filters.status;

            if (status !== null) {
                query.status = status;
            }

            const week =
                overrides.week !== undefined ? overrides.week : week_start;

            if (week !== null) {
                query.week = week;
            }

            router.get(
                InvoiceController.index.url({ query }),
                {},
                { preserveState: true, preserveScroll: true, replace },
            );
        },
        [filters, week_start],
    );

    const setStatus = useCallback(
        (status: InvoiceStatus | null): void => {
            visit({ status });
        },
        [visit],
    );

    const shiftWeek = useCallback(
        (days: number): void => {
            visit(
                {
                    week: shiftWeekStart(
                        week_start ?? currentWeekStart(),
                        days,
                    ),
                },
                true,
            );
        },
        [visit, week_start],
    );

    const toggleCurrentWeek = useCallback((): void => {
        visit({ week: week_start === null ? currentWeekStart() : null }, true);
    }, [visit, week_start]);

    return {
        status: filters.status,
        setStatus,
        weekStart: week_start,
        shiftWeek,
        toggleCurrentWeek,
    };
}
