import { useForm } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import {
    centsToDollarsInput,
    dollarsToCents,
    estimateInvoicePreview,
    percentToBps,
} from '@/lib/invoicing';
import type { SharedTeam } from '@/types/auth';
import type {
    Client,
    GenerateInvoicePayload,
    InvoiceGeneratorFormValues,
    InvoicePreview,
    InvoicingProjectOption,
    UnbilledTimeEntry,
} from '@/types/invoicing';

export type UseInvoiceGeneratorOptions = {
    clients: Client[];
    projects: InvoicingProjectOption[];
    entries: UnbilledTimeEntry[];
    teams: SharedTeam[];
    open?: boolean;
    onSubmitted?: () => void;
};

export type GeneratorFormErrors = Partial<
    Record<keyof InvoiceGeneratorFormValues | 'team_id', string>
>;

export type UseInvoiceGeneratorReturn = {
    values: InvoiceGeneratorFormValues;
    errors: GeneratorFormErrors;
    entryError: string | null;
    processing: boolean;
    selectedEntryIds: number[];
    selectedEntries: UnbilledTimeEntry[];
    preview: InvoicePreview;
    setValue: <K extends keyof InvoiceGeneratorFormValues>(
        key: K,
        value: InvoiceGeneratorFormValues[K],
    ) => void;
    toggleEntry: (entryId: number) => void;
    toggleAllEntries: () => void;
    submit: () => void;
};

/**
 * Format a Date as the `YYYY-MM-DD` string used by date inputs.
 */
function toInputDate(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

function buildInitialValues(): InvoiceGeneratorFormValues {
    const today = new Date();
    const dueDate = new Date();
    dueDate.setDate(dueDate.getDate() + 14);

    return {
        client_id: '',
        project_id: '',
        issue_date: toInputDate(today),
        due_date: toInputDate(dueDate),
        tax_percent: '',
        rate_dollars: '',
        notes: '',
    };
}

/**
 * Owns the state behind the invoice generator dialog: unbilled time-entry
 * selection, rate/tax overrides, a live preview that mirrors the server-side
 * totals math, and the `POST /invoices/generate` mutation.
 */
export function useInvoiceGenerator({
    clients,
    projects,
    entries,
    teams,
    open = true,
    onSubmitted,
}: UseInvoiceGeneratorOptions): UseInvoiceGeneratorReturn {
    const initialValues = useMemo(buildInitialValues, []);
    const form = useForm<InvoiceGeneratorFormValues>(initialValues);
    const [selectedEntryIds, setSelectedEntryIds] = useState<number[]>([]);
    const [entryError, setEntryError] = useState<string | null>(null);

    // Reset whenever the dialog opens with a fresh entry pool.
    useEffect(() => {
        if (!open) {
            return;
        }

        setSelectedEntryIds([]);
        setEntryError(null);
        form.resetAndClearErrors();
        form.setData(buildInitialValues());
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const setValue = useCallback(
        <K extends keyof InvoiceGeneratorFormValues>(
            key: K,
            value: InvoiceGeneratorFormValues[K],
        ): void => {
            form.setData((current) => {
                const next = { ...current, [key]: value };

                // Pre-fill the hourly rate override with the selected
                // client's default rate so the live preview reflects it
                // immediately, unless the user already typed an override.
                if (key === 'client_id' && current.rate_dollars === '') {
                    const client = clients.find(
                        (candidate) => candidate.id === Number(value),
                    );

                    if (
                        client !== undefined &&
                        client.default_hourly_rate_cents > 0
                    ) {
                        next.rate_dollars = centsToDollarsInput(
                            client.default_hourly_rate_cents,
                        );
                    }
                }

                return next;
            });
            form.clearErrors(key);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [clients],
    );

    const toggleEntry = useCallback((entryId: number): void => {
        setEntryError(null);
        setSelectedEntryIds((current) =>
            current.includes(entryId)
                ? current.filter((id) => id !== entryId)
                : [...current, entryId],
        );
    }, []);

    const toggleAllEntries = useCallback((): void => {
        setEntryError(null);
        setSelectedEntryIds((current) => {
            const allIds = entries.map((entry) => entry.id);

            return current.length === allIds.length ? [] : allIds;
        });
    }, [entries]);

    const selectedEntries = useMemo(
        () => entries.filter((entry) => selectedEntryIds.includes(entry.id)),
        [entries, selectedEntryIds],
    );

    const selectedProject = useMemo(
        () =>
            form.data.project_id === ''
                ? null
                : (projects.find(
                      (project) => project.id === Number(form.data.project_id),
                  ) ?? null),
        [form.data.project_id, projects],
    );

    const selectedClient = useMemo(
        () =>
            form.data.client_id === ''
                ? null
                : (clients.find(
                      (client) => client.id === Number(form.data.client_id),
                  ) ?? null),
        [form.data.client_id, clients],
    );

    const preview = useMemo(() => {
        const rateCents = dollarsToCents(form.data.rate_dollars);
        const taxRateBps = percentToBps(form.data.tax_percent) ?? 0;

        return estimateInvoicePreview(selectedEntries, rateCents, taxRateBps, {
            selectedProjectId: selectedProject?.id ?? null,
            projectRateCents: selectedProject?.hourly_rate_cents ?? null,
            clientRateCents: selectedClient?.default_hourly_rate_cents ?? null,
        });
    }, [
        form.data.rate_dollars,
        form.data.tax_percent,
        selectedEntries,
        selectedProject,
        selectedClient,
    ]);

    const submit = useCallback((): void => {
        if (form.data.client_id === '') {
            form.setError('client_id', 'Choose a client.');

            return;
        }

        if (selectedEntryIds.length === 0) {
            setEntryError('Select at least one time entry.');

            return;
        }

        if (form.data.issue_date === '') {
            form.setError('issue_date', 'Pick an issue date.');

            return;
        }

        if (form.data.due_date === '') {
            form.setError('due_date', 'Pick a due date.');

            return;
        }

        if (form.data.due_date < form.data.issue_date) {
            form.setError(
                'due_date',
                'Due date must be on or after the issue date.',
            );

            return;
        }

        const taxRateBps = percentToBps(form.data.tax_percent);

        if (form.data.tax_percent.trim() !== '' && taxRateBps === null) {
            form.setError('tax_percent', 'Enter a tax rate between 0 and 100.');

            return;
        }

        const rateCents = dollarsToCents(form.data.rate_dollars);

        if (form.data.rate_dollars.trim() !== '' && rateCents === null) {
            form.setError('rate_dollars', 'Enter a valid hourly rate.');

            return;
        }

        const payload: GenerateInvoicePayload = {
            // The invoice always belongs to the selected client's team,
            // falling back to the first shared team when no client is
            // selected yet so `team_id` validation never silently fails.
            team_id: selectedClient?.team_id ?? teams[0]?.id ?? 0,
            client_id: Number(form.data.client_id),
            project_id:
                form.data.project_id === ''
                    ? null
                    : Number(form.data.project_id),
            issue_date: form.data.issue_date,
            due_date: form.data.due_date,
            tax_rate_bps: taxRateBps,
            hourly_rate_cents: rateCents,
            time_entry_ids: selectedEntryIds,
            notes:
                form.data.notes.trim() === '' ? null : form.data.notes.trim(),
        };

        form.transform(() => payload);

        form.post(InvoiceController.generate.url(), {
            preserveScroll: true,
            onSuccess: () => {
                onSubmitted?.();
            },
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data, selectedEntryIds, selectedClient, teams]);

    return {
        values: form.data,
        errors: form.errors as Partial<
            Record<keyof InvoiceGeneratorFormValues | 'team_id', string>
        >,
        entryError,
        processing: form.processing,
        selectedEntryIds,
        selectedEntries,
        preview,
        setValue,
        toggleEntry,
        toggleAllEntries,
        submit,
    };
}
