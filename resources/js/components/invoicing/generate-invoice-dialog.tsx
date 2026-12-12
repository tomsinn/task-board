import { useState } from 'react';
import { Plus } from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ClientFormDialog } from '@/components/invoicing/client-form-dialog';
import { useInvoiceGenerator } from '@/hooks/use-invoice-generator';
import { formatCents, formatInvoiceDate } from '@/lib/invoicing';
import { formatDurationHuman } from '@/lib/time-tracking';
import type { SharedTeam } from '@/types/auth';
import type {
    Client,
    InvoicingProjectOption,
    UnbilledTimeEntry,
} from '@/types/invoicing';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    clients: Client[];
    projects: InvoicingProjectOption[];
    entries: UnbilledTimeEntry[];
    teams: SharedTeam[];
};

const NO_PROJECT = 'none';

/**
 * Dialog that turns selected unbilled time entries into an invoice. Offers
 * client/project selection, date, tax and hourly-rate overrides, an entry
 * picker, and a live totals preview that mirrors the server-side math.
 */
export function GenerateInvoiceDialog({
    open,
    onOpenChange,
    clients,
    projects,
    entries,
    teams,
}: Props) {
    const [createClientOpen, setCreateClientOpen] = useState(false);
    const {
        values,
        errors,
        entryError,
        processing,
        selectedEntryIds,
        preview,
        setValue,
        toggleEntry,
        toggleAllEntries,
        submit,
    } = useInvoiceGenerator({
        clients,
        projects,
        entries,
        teams,
        open,
        onSubmitted: () => onOpenChange(false),
    });

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        submit();
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Generate invoice</DialogTitle>
                    <DialogDescription>
                        Select the unbilled time entries to bill and confirm the
                        invoice details.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="grid gap-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice-client">Client</Label>
                            {clients.length === 0 ? (
                                <div
                                    className="grid gap-2 rounded-md border border-dashed px-3 py-4 text-center"
                                    data-testid="generator-no-clients"
                                >
                                    <p className="text-sm text-muted-foreground">
                                        No clients yet. Create one to bill this
                                        time.
                                    </p>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="justify-self-center"
                                        onClick={() =>
                                            setCreateClientOpen(true)
                                        }
                                        data-testid="create-first-client-button"
                                    >
                                        <Plus className="size-4" />
                                        Create your first client
                                    </Button>
                                </div>
                            ) : (
                                <Select
                                    value={values.client_id}
                                    onValueChange={(value) =>
                                        setValue('client_id', value)
                                    }
                                >
                                    <SelectTrigger id="invoice-client">
                                        <SelectValue placeholder="Select a client" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {clients.map((client) => (
                                            <SelectItem
                                                key={client.id}
                                                value={String(client.id)}
                                            >
                                                {client.company_name ??
                                                    client.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            )}
                            {errors.client_id !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.client_id}
                                </p>
                            )}
                            {errors.team_id !== undefined && (
                                <p
                                    className="text-xs text-destructive"
                                    data-testid="generator-team-id-error"
                                >
                                    {errors.team_id}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice-project">Project</Label>
                            <Select
                                value={
                                    values.project_id === ''
                                        ? NO_PROJECT
                                        : values.project_id
                                }
                                onValueChange={(value) =>
                                    setValue(
                                        'project_id',
                                        value === NO_PROJECT ? '' : value,
                                    )
                                }
                            >
                                <SelectTrigger id="invoice-project">
                                    <SelectValue placeholder="Select a project" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NO_PROJECT}>
                                        No project
                                    </SelectItem>
                                    {projects.map((project) => (
                                        <SelectItem
                                            key={project.id}
                                            value={String(project.id)}
                                        >
                                            {project.key} — {project.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice-issue-date">
                                Issue date
                            </Label>
                            <Input
                                id="invoice-issue-date"
                                type="date"
                                value={values.issue_date}
                                onChange={(event) =>
                                    setValue('issue_date', event.target.value)
                                }
                            />
                            {errors.issue_date !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.issue_date}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice-due-date">Due date</Label>
                            <Input
                                id="invoice-due-date"
                                type="date"
                                value={values.due_date}
                                onChange={(event) =>
                                    setValue('due_date', event.target.value)
                                }
                            />
                            {errors.due_date !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.due_date}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice-tax">Tax rate (%)</Label>
                            <Input
                                id="invoice-tax"
                                inputMode="decimal"
                                value={values.tax_percent}
                                onChange={(event) =>
                                    setValue('tax_percent', event.target.value)
                                }
                                placeholder="0"
                            />
                            {errors.tax_percent !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.tax_percent}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice-rate">
                                Hourly rate override ($)
                            </Label>
                            <Input
                                id="invoice-rate"
                                inputMode="decimal"
                                value={values.rate_dollars}
                                onChange={(event) =>
                                    setValue('rate_dollars', event.target.value)
                                }
                                placeholder="Project/client default"
                            />
                            {errors.rate_dollars !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.rate_dollars}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="invoice-notes">Notes</Label>
                        <Input
                            id="invoice-notes"
                            value={values.notes}
                            onChange={(event) =>
                                setValue('notes', event.target.value)
                            }
                            placeholder="Optional, shown on the invoice"
                        />
                    </div>

                    <div className="grid gap-1.5">
                        <div className="flex items-center justify-between">
                            <Label>Unbilled time entries</Label>
                            {entries.length > 0 && (
                                <label className="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                    <Checkbox
                                        checked={
                                            selectedEntryIds.length ===
                                            entries.length
                                        }
                                        onCheckedChange={() =>
                                            toggleAllEntries()
                                        }
                                    />
                                    Select all ({entries.length})
                                </label>
                            )}
                        </div>

                        {entries.length === 0 ? (
                            <p className="rounded-md border px-3 py-4 text-center text-sm text-muted-foreground">
                                No unbilled time entries available.
                            </p>
                        ) : (
                            <div
                                className="grid max-h-56 gap-0 overflow-y-auto rounded-md border"
                                data-testid="generator-entries"
                            >
                                {entries.map((entry) => (
                                    <label
                                        key={entry.id}
                                        className="flex cursor-pointer items-center gap-3 border-b px-3 py-2 last:border-b-0 hover:bg-muted/50"
                                    >
                                        <Checkbox
                                            checked={selectedEntryIds.includes(
                                                entry.id,
                                            )}
                                            onCheckedChange={() =>
                                                toggleEntry(entry.id)
                                            }
                                        />
                                        <span className="grid min-w-0 flex-1 gap-0.5">
                                            <span className="truncate text-sm">
                                                {entry.description ??
                                                    entry.task?.title ??
                                                    'Time entry'}
                                            </span>
                                            <span className="truncate text-xs text-muted-foreground">
                                                {formatInvoiceDate(
                                                    entry.started_at,
                                                )}{' '}
                                                · {entry.project.key} ·{' '}
                                                {entry.user.name}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-right text-xs tabular-nums">
                                            {formatDurationHuman(
                                                entry.duration_seconds,
                                            )}
                                            <span className="block text-muted-foreground">
                                                {formatCents(
                                                    entry.estimated_amount_cents,
                                                )}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </div>
                        )}
                        {entryError !== null && (
                            <p className="text-xs text-destructive">
                                {entryError}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1 rounded-md border bg-muted/40 px-3 py-2 text-sm">
                        <div className="flex justify-between">
                            <span className="text-muted-foreground">
                                Total time
                            </span>
                            <span className="tabular-nums">
                                {formatDurationHuman(preview.totalMinutes * 60)}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-muted-foreground">
                                Subtotal
                            </span>
                            <span className="tabular-nums">
                                {formatCents(preview.subtotalCents)}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-muted-foreground">Tax</span>
                            <span className="tabular-nums">
                                {formatCents(preview.taxCents)}
                            </span>
                        </div>
                        <div
                            className="flex justify-between font-semibold"
                            data-testid="generator-preview-total"
                        >
                            <span>Total</span>
                            <span className="tabular-nums">
                                {formatCents(preview.totalCents)}
                            </span>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                            disabled={processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing || entries.length === 0}
                            data-testid="generate-invoice-submit"
                        >
                            {processing ? 'Generating…' : 'Generate invoice'}
                        </Button>
                    </DialogFooter>
                </form>

                <ClientFormDialog
                    open={createClientOpen}
                    onOpenChange={setCreateClientOpen}
                    teams={teams}
                />
            </DialogContent>
        </Dialog>
    );
}
