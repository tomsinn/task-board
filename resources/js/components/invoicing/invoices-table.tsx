import { Link } from '@inertiajs/react';
import { Card, CardContent } from '@/components/ui/card';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import { InvoiceStatusBadge } from '@/components/invoicing/invoice-status-badge';
import { formatCents, formatInvoiceDate } from '@/lib/invoicing';
import type { Invoice } from '@/types/invoicing';

type Props = {
    invoices: Invoice[];
};

/**
 * Read-only list of invoices rendered as cards: number, client, project,
 * issue/due dates, status badge, and total. Each number deep-links to the
 * invoice document page.
 */
export function InvoicesTable({ invoices }: Props) {
    if (invoices.length === 0) {
        return (
            <Card className="py-10" data-testid="invoices-empty">
                <CardContent className="text-center text-sm text-muted-foreground">
                    No invoices yet. Generate one from your unbilled time
                    entries.
                </CardContent>
            </Card>
        );
    }

    return (
        <Card className="gap-0 divide-y py-0" data-testid="invoices-list">
            {invoices.map((invoice) => (
                <div
                    key={invoice.id}
                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                    data-testid={`invoice-row-${invoice.id}`}
                >
                    <div className="grid min-w-0 gap-0.5">
                        <Link
                            href={InvoiceController.show.url({
                                invoice: invoice.id,
                            })}
                            className="truncate font-medium hover:underline"
                            prefetch
                        >
                            {invoice.invoice_number}
                        </Link>
                        <span className="truncate text-xs text-muted-foreground">
                            {invoice.client.company_name ?? invoice.client.name}
                            {invoice.project !== null
                                ? ` — ${invoice.project.name}`
                                : ''}
                        </span>
                    </div>

                    <div className="flex items-center gap-6">
                        <div className="grid hidden gap-0.5 text-right sm:grid">
                            <span className="text-xs text-muted-foreground">
                                Issued {formatInvoiceDate(invoice.issue_date)}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                Due {formatInvoiceDate(invoice.due_date)}
                            </span>
                        </div>
                        <InvoiceStatusBadge status={invoice.status} />
                        <span className="w-24 text-right font-semibold tabular-nums">
                            {formatCents(invoice.total_cents)}
                        </span>
                    </div>
                </div>
            ))}
        </Card>
    );
}
