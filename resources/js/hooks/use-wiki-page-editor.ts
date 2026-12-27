import { router } from '@inertiajs/react';
import { useCallback, useMemo, useState } from 'react';
import WikiPageController from '@/actions/App/Http/Controllers/WikiPageController';
import {
    defaultWikiFormValues,
    wikiFormValuesToPayload,
    wikiPageToFormValues,
} from '@/lib/wiki';
import type { WikiPage, WikiPageFormValues } from '@/types/wiki';

export type UseWikiPageEditorReturn = {
    isEditing: boolean;
    isDirty: boolean;
    editingPage: WikiPage | null;
    values: WikiPageFormValues;
    errors: Partial<Record<keyof WikiPageFormValues, string>>;
    processing: boolean;
    canSubmit: boolean;
    setValue: <K extends keyof WikiPageFormValues>(
        key: K,
        value: WikiPageFormValues[K],
    ) => void;
    startEditing: (page: WikiPage) => void;
    cancelEditing: () => void;
    submitUpdate: (onUpdated?: () => void) => void;
};

/**
 * Owns the inline wiki page editor state: which page is being edited, its
 * form values, validation errors, and the PATCH request that persists them.
 * Server-side WikiPagePolicy remains the source of truth for edit access.
 */
export function useWikiPageEditor(): UseWikiPageEditorReturn {
    const [editingPage, setEditingPage] = useState<WikiPage | null>(null);
    const [values, setValues] = useState<WikiPageFormValues>(
        defaultWikiFormValues(),
    );
    const [errors, setErrors] = useState<
        Partial<Record<keyof WikiPageFormValues, string>>
    >({});
    const [processing, setProcessing] = useState(false);

    const setValue = useCallback(
        <K extends keyof WikiPageFormValues>(
            key: K,
            value: WikiPageFormValues[K],
        ): void => {
            setValues((current) => ({ ...current, [key]: value }));
        },
        [],
    );

    const startEditing = useCallback((page: WikiPage): void => {
        setEditingPage(page);
        setValues(wikiPageToFormValues(page));
        setErrors({});
    }, []);

    const cancelEditing = useCallback((): void => {
        setEditingPage(null);
        setValues(defaultWikiFormValues());
        setErrors({});
    }, []);

    const isDirty = useMemo((): boolean => {
        if (editingPage === null) {
            return false;
        }

        const initial = wikiPageToFormValues(editingPage);

        return (
            values.title !== initial.title ||
            values.parent_id !== initial.parent_id ||
            values.icon !== initial.icon ||
            values.content !== initial.content ||
            values.is_pinned !== initial.is_pinned
        );
    }, [editingPage, values]);

    const canSubmit = values.title.trim() !== '';

    const submitUpdate = useCallback(
        (onUpdated?: () => void): void => {
            if (editingPage === null) {
                return;
            }

            setProcessing(true);
            setErrors({});

            router.patch(
                WikiPageController.update.url({ wikiPage: editingPage.id }),
                wikiFormValuesToPayload(values),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        onUpdated?.();
                        setEditingPage(null);
                        setValues(defaultWikiFormValues());
                    },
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
        [editingPage, values],
    );

    return {
        isEditing: editingPage !== null,
        isDirty,
        editingPage,
        values,
        errors,
        processing,
        canSubmit,
        setValue,
        startEditing,
        cancelEditing,
        submitUpdate,
    };
}
