import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { ClientFormDialog } from '@/components/invoicing/client-form-dialog';
import { ClientsPanel } from '@/components/invoicing/clients-panel';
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
import { usePermission } from '@/hooks/use-permission';
import { formatWeekRange } from '@/lib/time-tracking';
import invoicesRoutes from '@/routes/invoices';
import type { PageProps } from '@/types';
import type {
    Client,
    InvoiceStatus,
    InvoicingIndexProps,
} from '@/types/invoicing';

const STATUS_ALL = 'all';

const STATUS_OPTIONS: { value: InvoiceStatus; label: string }[] = [
    { value: 'draft', label: 'Draft' },
    { value: 'sent', label: 'Sent' },
    { value: 'paid', label: 'Paid' },
    { value: 'void', label: 'Void' },
];

export default function Invoices() {
    const {
        clients,
        projects,
        unbilled_entries,
        unbilled_totals,
        invoices,
        week_start,
        week_end,
    } = usePage<InvoicingIndexProps>().props;
    const { teams } = usePage<PageProps>().props;
    const { status, setStatus, shiftWeek, toggleCurrentWeek } =
        useInvoicingFilter();
    const { can } = usePermission();
    const [generateOpen, setGenerateOpen] = useState(false);
    const [clientDialogOpen, setClientDialogOpen] = useState(false);
    const [editingClient, setEditingClient] = useState<Client | null>(null);

    const openEditDialog = (client: Client): void => {
        setEditingClient(client);
        setClientDialogOpen(true);
    };

    const closeClientDialog = (open: boolean): void => {
        setClientDialogOpen(open);

        if (!open) {
            setEditingClient(null);
        }
    };

    return (
        <>
            <Head title="Invoices" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">Invoices</h1>
                        <p className="text-sm text-muted-foreground">
                            {week_start !== null && week_end !== null
                                ? formatWeekRange(week_start, week_end)
                                : 'Bill unbilled time to your clients.'}
                        </p>
                    </div>
                    <div className="flex items-end gap-3">
                        <div className="flex items-center gap-2">
                            <Button
                                variant="outline"
                                size="icon"
                                onClick={() => shiftWeek(-7)}
                                aria-label="Previous week"
                            >
                                <ChevronLeft className="size-4" />
                            </Button>
                            <Button
                                variant="outline"
                                size="icon"
                                onClick={() => shiftWeek(7)}
                                aria-label="Next week"
                            >
                                <ChevronRight className="size-4" />
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={toggleCurrentWeek}
                            >
                                {week_start !== null
                                    ? 'All weeks'
                                    : 'This week'}
                            </Button>
                        </div>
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
                        {can('clients.create') && (
                            <Button
                                variant="outline"
                                onClick={() => closeClientDialog(true)}
                                data-testid="new-client-button"
                            >
                                <Plus className="size-4" />
                                New client
                            </Button>
                        )}
                        {can('invoices.create') && (
                            <Button
                                onClick={() => setGenerateOpen(true)}
                                disabled={unbilled_entries.length === 0}
                                data-testid="generate-invoice-button"
                            >
                                <Plus className="size-4" />
                                Generate invoice
                            </Button>
                        )}
                    </div>
                </div>

                <InvoicingSummaryBar
                    totals={unbilled_totals}
                    invoices={invoices}
                />

                <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <InvoicesTable invoices={invoices} />
                    {can('clients.view') && (
                        <ClientsPanel
                            clients={clients}
                            onEdit={openEditDialog}
                        />
                    )}
                </div>

                <ClientFormDialog
                    open={clientDialogOpen}
                    onOpenChange={closeClientDialog}
                    teams={teams ?? []}
                    client={editingClient}
                />

                <GenerateInvoiceDialog
                    open={generateOpen}
                    onOpenChange={setGenerateOpen}
                    clients={clients}
                    projects={projects}
                    entries={unbilled_entries}
                    teams={teams ?? []}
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
