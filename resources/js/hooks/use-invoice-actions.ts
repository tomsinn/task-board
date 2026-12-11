import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import type { Invoice, InvoiceStatus } from '@/types/invoicing';

/**
 * Allowed status transitions, mirroring TransitionInvoiceStatusAction:
 * draft -> sent/void, sent -> paid/void, paid and void are terminal.
 */
export const INVOICE_TRANSITIONS: Record<InvoiceStatus, InvoiceStatus[]> = {
    draft: ['sent', 'void'],
    sent: ['paid', 'void'],
    paid: [],
    void: [],
};

/**
 * Get the statuses the given invoice may transition to.
 */
export function allowedInvoiceTransitions(
    status: InvoiceStatus,
): InvoiceStatus[] {
    return INVOICE_TRANSITIONS[status];
}

/**
 * Inertia mutations for the invoice lifecycle: status transitions and
 * deleting draft invoices (which returns their time entries to the
 * unbilled pool). Transitions not allowed by the lifecycle are no-ops.
 */
export function useInvoiceActions() {
    const transitionTo = useCallback(
        (invoice: Invoice, status: InvoiceStatus): void => {
            if (!INVOICE_TRANSITIONS[invoice.status].includes(status)) {
                return;
            }

            router.patch(
                InvoiceController.updateStatus.url({ invoice: invoice.id }),
                { status },
                { preserveScroll: true },
            );
        },
        [],
    );

    const markAsSent = useCallback(
        (invoice: Invoice): void => {
            transitionTo(invoice, 'sent');
        },
        [transitionTo],
    );

    const markAsPaid = useCallback(
        (invoice: Invoice): void => {
            transitionTo(invoice, 'paid');
        },
        [transitionTo],
    );

    const voidInvoice = useCallback(
        (invoice: Invoice): void => {
            transitionTo(invoice, 'void');
        },
        [transitionTo],
    );

    const remove = useCallback((invoice: Invoice): void => {
        if (invoice.status !== 'draft') {
            return;
        }

        router.delete(InvoiceController.destroy.url({ invoice: invoice.id }), {
            preserveScroll: true,
        });
    }, []);

    return { transitionTo, markAsSent, markAsPaid, voidInvoice, remove };
}
