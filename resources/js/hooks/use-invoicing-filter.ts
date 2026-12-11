import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import type { InvoiceStatus, InvoicingIndexProps } from '@/types/invoicing';

export type UseInvoicingFilterReturn = {
    status: InvoiceStatus | null;
    setStatus: (status: InvoiceStatus | null) => void;
};

/**
 * Owns the server-side invoice list state for the invoicing overview. The
 * status filter round-trips through the Inertia router so
 * `InvoicesIndexRequest` stays the single source of truth.
 */
export function useInvoicingFilter(): UseInvoicingFilterReturn {
    const { filters } = usePage<InvoicingIndexProps>().props;

    const setStatus = useCallback(
        (status: InvoiceStatus | null): void => {
            const query: Record<string, string> = {};

            if (filters.team_id !== null) {
                query.team_id = String(filters.team_id);
            }

            if (status !== null) {
                query.status = status;
            }

            router.get(
                InvoiceController.index.url({ query }),
                {},
                { preserveState: true, preserveScroll: true },
            );
        },
        [filters],
    );

    return { status: filters.status, setStatus };
}
