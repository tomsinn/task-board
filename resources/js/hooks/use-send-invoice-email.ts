import { useForm } from '@inertiajs/react';
import { useCallback, useEffect } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import type { SendInvoiceEmailPayload } from '@/types/invoicing';

export type SendInvoiceEmailFormValues = {
    email: string;
    message: string;
};

const INITIAL_VALUES: SendInvoiceEmailFormValues = {
    email: '',
    message: '',
};

export type UseSendInvoiceEmailOptions = {
    invoiceId: number;
    open?: boolean;
    onSubmitted?: () => void;
};

export type UseSendInvoiceEmailReturn = {
    values: SendInvoiceEmailFormValues;
    errors: Partial<Record<keyof SendInvoiceEmailFormValues, string>>;
    processing: boolean;
    setValue: <K extends keyof SendInvoiceEmailFormValues>(
        key: K,
        value: SendInvoiceEmailFormValues[K],
    ) => void;
    submit: () => void;
};

/**
 * Owns the Inertia form state behind the send-invoice-email dialog: field
 * values and the queued-delivery mutation dispatch.
 */
export function useSendInvoiceEmail({
    invoiceId,
    open = true,
    onSubmitted,
}: UseSendInvoiceEmailOptions): UseSendInvoiceEmailReturn {
    const form = useForm<SendInvoiceEmailFormValues>(INITIAL_VALUES);

    // Reset whenever the dialog (re)opens.
    useEffect(() => {
        if (!open) {
            return;
        }

        form.resetAndClearErrors();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const setValue = useCallback(
        <K extends keyof SendInvoiceEmailFormValues>(
            key: K,
            value: SendInvoiceEmailFormValues[K],
        ): void => {
            form.setData((current) => ({ ...current, [key]: value }));
            form.clearErrors(key);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    const submit = useCallback((): void => {
        const payload: SendInvoiceEmailPayload = {
            email:
                form.data.email.trim() === '' ? null : form.data.email.trim(),
            message:
                form.data.message.trim() === ''
                    ? null
                    : form.data.message.trim(),
        };

        form.transform(() => payload);

        form.post(InvoiceController.sendEmail.url({ invoice: invoiceId }), {
            preserveScroll: true,
            onSuccess: () => {
                onSubmitted?.();
            },
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data, invoiceId]);

    return {
        values: form.data,
        errors: form.errors as Partial<
            Record<keyof SendInvoiceEmailFormValues, string>
        >,
        processing: form.processing,
        setValue,
        submit,
    };
}
