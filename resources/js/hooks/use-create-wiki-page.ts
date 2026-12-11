import { router } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import WikiPageController from '@/actions/App/Http/Controllers/WikiPageController';
import { defaultWikiFormValues, wikiFormValuesToPayload } from '@/lib/wiki';
import type { WikiPageFormValues } from '@/types/wiki';

export type UseCreateWikiPageReturn = {
    values: WikiPageFormValues;
    errors: Partial<Record<keyof WikiPageFormValues, string>>;
    processing: boolean;
    canSubmit: boolean;
    setValue: <K extends keyof WikiPageFormValues>(
        key: K,
        value: WikiPageFormValues[K],
    ) => void;
    submitCreate: (onCreated?: () => void) => void;
};

/**
 * Owns the form state for the wiki create dialog: resets whenever the dialog
 * opens or targets a different default parent, tracks validation errors, and
 * posts the new page into the active team via Inertia.
 */
export function useCreateWikiPage(
    teamId: number,
    defaultParentId: number | null,
    open: boolean,
): UseCreateWikiPageReturn {
    const initialValues = useMemo(
        () => defaultWikiFormValues(defaultParentId),
        [defaultParentId],
    );

    const [values, setValues] = useState<WikiPageFormValues>(initialValues);
    const [errors, setErrors] = useState<
        Partial<Record<keyof WikiPageFormValues, string>>
    >({});
    const [processing, setProcessing] = useState(false);

    // Reset the form whenever the dialog (re)opens or targets another parent.
    useEffect(() => {
        setValues(initialValues);
        setErrors({});
    }, [initialValues, open]);

    const setValue = useCallback(
        <K extends keyof WikiPageFormValues>(
            key: K,
            value: WikiPageFormValues[K],
        ): void => {
            setValues((current) => ({ ...current, [key]: value }));
        },
        [],
    );

    const canSubmit = values.title.trim() !== '';

    const submitCreate = useCallback(
        (onCreated?: () => void): void => {
            setProcessing(true);
            setErrors({});

            router.post(
                WikiPageController.store.url(),
                { team_id: teamId, ...wikiFormValuesToPayload(values) },
                {
                    preserveScroll: true,
                    onSuccess: () => onCreated?.(),
                    onError: (formErrors) =>
                        setErrors(
                            formErrors as Partial<
                                Record<keyof WikiPageFormValues, string>
                            >,
                        ),
                    onFinish: () => setProcessing(false),
                },
            );
        },
        [values, teamId],
    );

    return {
        values,
        errors,
        processing,
        canSubmit,
        setValue,
        submitCreate,
    };
}
