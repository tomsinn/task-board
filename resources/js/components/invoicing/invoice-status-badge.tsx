import { Badge } from '@/components/ui/badge';
import type { InvoiceStatus } from '@/types/invoicing';

/**
 * Status pill styles keyed by invoice status.
 */
const STATUS_STYLES: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    paid: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    void: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
};

/**
 * Default human labels keyed by invoice status.
 */
const STATUS_LABELS: Record<InvoiceStatus, string> = {
    draft: 'Draft',
    sent: 'Sent',
    paid: 'Paid',
    void: 'Void',
};

type Props = {
    status: InvoiceStatus;
    label?: string;
};

/**
 * Small colored badge rendering an invoice's lifecycle status.
 */
export function InvoiceStatusBadge({ status, label }: Props) {
    return (
        <Badge variant="outline" className={STATUS_STYLES[status]}>
            {label ?? STATUS_LABELS[status]}
        </Badge>
    );
}
