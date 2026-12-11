import { useForm } from '@inertiajs/react';
import { useCallback, useEffect, useMemo } from 'react';
import ClientController from '@/actions/App/Http/Controllers/ClientController';
import { centsToDollarsInput, dollarsToCents } from '@/lib/invoicing';
import type { SharedTeam } from '@/types/auth';
import type { Client, ClientFormValues } from '@/types/invoicing';

export type UseClientFormOptions = {
    teams: SharedTeam[];
    client?: Client | null;
    open?: boolean;
    onSubmitted?: () => void;
};

export type UseClientFormReturn = {
    values: ClientFormValues;
    errors: Partial<Record<keyof ClientFormValues, string>>;
    processing: boolean;
    setValue: <K extends keyof ClientFormValues>(
        key: K,
        value: ClientFormValues[K],
    ) => void;
    submit: () => void;
};

/**
 * Build the initial form values for the client dialog. When editing an
 * existing client, prefill from it; otherwise default to the first team.
 */
function buildClientFormValues(
    client: Client | null,
    teams: SharedTeam[],
): ClientFormValues {
    if (client !== null) {
        return {
            team_id: String(client.team_id),
            name: client.name,
            company_name: client.company_name ?? '',
            email: client.email ?? '',
            address: client.address ?? '',
            rate_dollars: centsToDollarsInput(client.default_hourly_rate_cents),
            currency: client.currency,
            notes: client.notes ?? '',
        };
    }

    const firstTeam = teams[0] ?? null;

    return {
        team_id: firstTeam !== null ? String(firstTeam.id) : '',
        name: '',
        company_name: '',
        email: '',
        address: '',
        rate_dollars: '',
        currency: 'USD',
        notes: '',
    };
}

/**
 * Owns the Inertia form state behind the client create/edit dialog:
 * field values, dollar-rate parsing, and the store/update mutation dispatch.
 */
export function useClientForm({
    teams,
    client = null,
    open = true,
    onSubmitted,
}: UseClientFormOptions): UseClientFormReturn {
    const initialValues = useMemo(
        () => buildClientFormValues(client, teams),
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [client, teams],
    );
    const form = useForm<ClientFormValues>(initialValues);

    // Reset whenever the dialog (re)opens or targets another client.
    useEffect(() => {
        if (!open) {
            return;
        }

        form.resetAndClearErrors();
        form.setData(initialValues);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, client]);

    const setValue = useCallback(
        <K extends keyof ClientFormValues>(
            key: K,
            value: ClientFormValues[K],
        ): void => {
            form.setData((current) => ({ ...current, [key]: value }));
            form.clearErrors(key);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    const submit = useCallback((): void => {
        if (form.data.team_id === '') {
            form.setError('team_id', 'Choose a team.');

            return;
        }

        if (form.data.name.trim() === '') {
            form.setError('name', 'Enter a client name.');

            return;
        }

        const rateCents = dollarsToCents(form.data.rate_dollars);

        if (form.data.rate_dollars.trim() !== '' && rateCents === null) {
            form.setError('rate_dollars', 'Enter a valid hourly rate.');

            return;
        }

        const payload: Record<string, unknown> = {
            team_id: Number(form.data.team_id),
            name: form.data.name.trim(),
            email:
                form.data.email.trim() === '' ? null : form.data.email.trim(),
            company_name:
                form.data.company_name.trim() === ''
                    ? null
                    : form.data.company_name.trim(),
            address:
                form.data.address.trim() === ''
                    ? null
                    : form.data.address.trim(),
            currency:
                form.data.currency.trim() === ''
                    ? 'USD'
                    : form.data.currency.trim().toUpperCase(),
            notes:
                form.data.notes.trim() === '' ? null : form.data.notes.trim(),
        };

        // Omit the rate when empty so the column default (create) or the
        // existing value (update, `sometimes` validation) is kept.
        if (rateCents !== null) {
            payload.default_hourly_rate_cents = rateCents;
        }

        form.transform(() => payload);

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                onSubmitted?.();
            },
        };

        if (client !== null) {
            form.patch(
                ClientController.update.url({ client: client.id }),
                options,
            );
        } else {
            form.post(ClientController.store.url(), options);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data, client]);

    return {
        values: form.data,
        errors: form.errors as Partial<Record<keyof ClientFormValues, string>>,
        processing: form.processing,
        setValue,
        submit,
    };
}
