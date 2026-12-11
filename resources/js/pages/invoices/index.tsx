import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Plus } from 'lucide-react';
import { GenerateInvoiceDialog } from '@/components/invoicing/generate-invoice-dialog';
import { InvoicesTable } from '@/components/invoicing/invoices-table';
import { InvoicingSummaryBar } from '@/components/invoicing/invoicing-summary-bar';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useInvoicingFilter } from '@/hooks/use-invoicing-filter';
import invoicesRoutes from '@/routes/invoices';
import type { InvoiceStatus, InvoicingIndexProps } from '@/types/invoicing';

const STATUS_ALL = 'all';

const STATUS_OPTIONS: { value: InvoiceStatus; label: string }[] = [
    { value: 'draft', label: 'Draft' },
    { value: 'sent', label: 'Sent' },
    { value: 'paid', label: 'Paid' },
    { value: 'void', label: 'Void' },
];

export default function Invoices() {
    const { clients, projects, unbilled_entries, unbilled_totals, invoices } =
        usePage<InvoicingIndexProps>().props;
    const { status, setStatus } = useInvoicingFilter();
    const [generateOpen, setGenerateOpen] = useState(false);

    return (
        <>
            <Head title="Invoices" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">Invoices</h1>
                        <p className="text-sm text-muted-foreground">
                            Bill unbilled time to your clients.
                        </p>
                    </div>
                    <div className="flex items-end gap-3">
                        <div className="grid w-40 gap-1.5">
                            <Label htmlFor="filter-status">Status</Label>
                            <Select
                                value={status ?? STATUS_ALL}
                                onValueChange={(value) =>
                                    setStatus(
                                        value === STATUS_ALL
                                            ? null
                                            : (value as InvoiceStatus),
                                    )
                                }
                            >
                                <SelectTrigger id="filter-status">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={STATUS_ALL}>
                                        All statuses
                                    </SelectItem>
                                    {STATUS_OPTIONS.map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <Button
                            onClick={() => setGenerateOpen(true)}
                            disabled={unbilled_entries.length === 0}
                            data-testid="generate-invoice-button"
                        >
                            <Plus className="size-4" />
                            Generate invoice
                        </Button>
                    </div>
                </div>

                <InvoicingSummaryBar
                    totals={unbilled_totals}
                    invoices={invoices}
                />

                <InvoicesTable invoices={invoices} />

                <GenerateInvoiceDialog
                    open={generateOpen}
                    onOpenChange={setGenerateOpen}
                    clients={clients}
                    projects={projects}
                    entries={unbilled_entries}
                />
            </div>
        </>
    );
}

Invoices.layout = {
    breadcrumbs: [
        {
            title: 'Invoices',
            href: invoicesRoutes.index(),
        },
    ],
};
