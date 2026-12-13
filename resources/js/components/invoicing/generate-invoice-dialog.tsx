import { useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ClientFormDialog } from '@/components/invoicing/client-form-dialog';
import { InvoiceGeneratorDetailsFields } from '@/components/invoicing/invoice-generator-details-fields';
import { InvoiceUnbilledEntriesPicker } from '@/components/invoicing/invoice-unbilled-entries-picker';
import { useInvoiceGenerator } from '@/hooks/use-invoice-generator';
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
                    <InvoiceGeneratorDetailsFields
                        values={values}
                        errors={errors}
                        clients={clients}
                        projects={projects}
                        setValue={setValue}
                        onCreateClient={() => setCreateClientOpen(true)}
                    />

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

                    <InvoiceUnbilledEntriesPicker
                        entries={entries}
                        selectedEntryIds={selectedEntryIds}
                        onToggleEntry={toggleEntry}
                        onToggleAllEntries={toggleAllEntries}
                        error={entryError}
                        preview={preview}
                    />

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
