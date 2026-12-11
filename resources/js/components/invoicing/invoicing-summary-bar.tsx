import { Card } from '@/components/ui/card';
import { formatCents } from '@/lib/invoicing';
import { formatDurationHuman } from '@/lib/time-tracking';
import type { Invoice, InvoicingSummary } from '@/types/invoicing';

type Props = {
    totals: InvoicingSummary;
    invoices: Invoice[];
};

/**
 * Invoicing overview summary bar: unbilled time and estimated value,
 * plus counts of invoices by lifecycle status.
 */
export function InvoicingSummaryBar({ totals, invoices }: Props) {
    const countByStatus = (status: Invoice['status']): number =>
        invoices.filter((invoice) => invoice.status === status).length;

    return (
        <Card className="py-4" data-testid="invoicing-summary">
            <div className="flex flex-wrap items-center gap-x-8 gap-y-2 px-5">
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">
                        Unbilled time
                    </span>
                    <span className="text-lg font-semibold tabular-nums">
                        {formatDurationHuman(totals.minutes * 60)}
                    </span>
                </div>
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">
                        Unbilled estimate
                    </span>
                    <span className="text-lg font-semibold tabular-nums">
                        {formatCents(totals.estimated_amount_cents)}
                    </span>
                </div>
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">
                        Draft invoices
                    </span>
                    <span className="text-lg font-semibold tabular-nums">
                        {countByStatus('draft')}
                    </span>
                </div>
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">Sent</span>
                    <span className="text-lg font-semibold tabular-nums">
                        {countByStatus('sent')}
                    </span>
                </div>
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">Paid</span>
                    <span className="text-lg font-semibold tabular-nums">
                        {countByStatus('paid')}
                    </span>
                </div>
            </div>
        </Card>
    );
}
