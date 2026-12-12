import { Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { InvoiceStatusBadge } from '@/components/invoicing/invoice-status-badge';
import {
    allowedInvoiceTransitions,
    useInvoiceActions,
} from '@/hooks/use-invoice-actions';
import { usePermission } from '@/hooks/use-permission';
import { formatCents, formatInvoiceDate } from '@/lib/invoicing';
import { formatDurationHuman } from '@/lib/time-tracking';
import type { Invoice, InvoiceStatus } from '@/types/invoicing';

type Props = {
    invoice: Invoice;
};

/**
 * Button labels for the invoice lifecycle transitions.
 */
const TRANSITION_LABELS: Record<InvoiceStatus, string> = {
    draft: 'Mark as draft',
    sent: 'Mark as sent',
    paid: 'Mark as paid',
    void: 'Void invoice',
};

/**
 * Document-style invoice view: header with number/status, bill-to client,
 * line items, totals, notes, and lifecycle action buttons.
 */
export function InvoiceDocumentCard({ invoice }: Props) {
    const { markAsSent, markAsPaid, voidInvoice, remove } = useInvoiceActions();
    const { can } = usePermission();
    const canUpdateInvoices = can('invoices.update');
    const transitions = allowedInvoiceTransitions(invoice.status);

    const handleTransition = (status: InvoiceStatus): void => {
        switch (status) {
            case 'sent':
                markAsSent(invoice);
                break;
            case 'paid':
                markAsPaid(invoice);
                break;
            default:
                voidInvoice(invoice);
        }
    };

    return (
        <Card data-testid="invoice-document">
            <CardContent className="grid gap-6 px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="grid gap-1">
                        <div className="flex items-center gap-3">
                            <h2 className="text-lg font-semibold">
                                {invoice.invoice_number}
                            </h2>
                            <InvoiceStatusBadge
                                status={invoice.status}
                                label={invoice.status_label}
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {invoice.client.company_name ?? invoice.client.name}
                            {invoice.project !== null
                                ? ` · ${invoice.project.key} — ${invoice.project.name}`
                                : ''}
                        </p>
                    </div>
                    <div className="grid gap-0.5 text-right text-sm">
                        <span>
                            Issued {formatInvoiceDate(invoice.issue_date)}
                        </span>
                        <span>Due {formatInvoiceDate(invoice.due_date)}</span>
                    </div>
                </div>

                <Separator />

                <div className="grid gap-0 divide-y">
                    <div className="grid grid-cols-[1fr_auto_auto] gap-4 pb-2 text-xs font-medium text-muted-foreground">
                        <span>Description</span>
                        <span className="text-right">Time</span>
                        <span className="w-24 text-right">Amount</span>
                    </div>
                    {invoice.items.map((item) => (
                        <div
                            key={item.id}
                            className="grid grid-cols-[1fr_auto_auto] gap-4 py-2 text-sm"
                            data-testid={`invoice-item-${item.id}`}
                        >
                            <span className="min-w-0 truncate">
                                {item.description ?? 'Time entry'}
                            </span>
                            <span className="text-right text-muted-foreground tabular-nums">
                                {formatDurationHuman(
                                    item.quantity_minutes * 60,
                                )}{' '}
                                @ {formatCents(item.unit_rate_cents)}/hr
                            </span>
                            <span className="w-24 text-right tabular-nums">
                                {formatCents(item.amount_cents)}
                            </span>
                        </div>
                    ))}
                </div>

                <div className="grid gap-1 justify-self-end text-sm">
                    <div className="flex justify-between gap-12">
                        <span className="text-muted-foreground">Subtotal</span>
                        <span className="tabular-nums">
                            {formatCents(invoice.subtotal_cents)}
                        </span>
                    </div>
                    <div className="flex justify-between gap-12">
                        <span className="text-muted-foreground">
                            Tax (
                            {Number((invoice.tax_rate_bps / 100).toFixed(2))}
                            %)
                        </span>
                        <span className="tabular-nums">
                            {formatCents(invoice.tax_cents)}
                        </span>
                    </div>
                    <Separator />
                    <div
                        className="flex justify-between gap-12 text-base font-semibold"
                        data-testid="invoice-total"
                    >
                        <span>Total</span>
                        <span className="tabular-nums">
                            {formatCents(invoice.total_cents)}
                        </span>
                    </div>
                </div>

                {invoice.notes !== null && (
                    <div className="grid gap-1 rounded-md border bg-muted/40 px-4 py-3">
                        <span className="text-xs font-medium text-muted-foreground">
                            Notes
                        </span>
                        <p className="text-sm">{invoice.notes}</p>
                    </div>
                )}

                <div className="flex flex-wrap items-center gap-2">
                    {canUpdateInvoices &&
                        transitions.map((status) => (
                            <Button
                                key={status}
                                variant={
                                    status === 'void' ? 'outline' : 'default'
                                }
                                onClick={() => handleTransition(status)}
                            >
                                {TRANSITION_LABELS[status]}
                            </Button>
                        ))}
                    {can('invoices.delete') && invoice.status === 'draft' && (
                        <Button
                            variant="outline"
                            className="ml-auto text-destructive"
                            onClick={() => remove(invoice)}
                            aria-label="Delete draft invoice"
                        >
                            <Trash2 className="size-4" />
                            Delete draft
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
