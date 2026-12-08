import { router } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import BoardController from '@/actions/App/Http/Controllers/BoardController';
import {
    defaultTaskFormValues,
    formValuesToPayload,
    NONE_VALUE,
} from '@/lib/task-form';
import type { TaskFormValues } from '@/types/board';

export type UseCreateTaskReturn = {
    values: TaskFormValues;
    errors: Partial<Record<keyof TaskFormValues, string>>;
    processing: boolean;
    canSubmit: boolean;
    setValue: <K extends keyof TaskFormValues>(
        key: K,
        value: TaskFormValues[K],
    ) => void;
    submitCreate: (onCreated?: () => void) => void;
};

/**
 * Owns the form state for the quick-create sheet: resets whenever the
 * sheet opens or targets a different column, tracks validation errors,
 * and posts the new task via Inertia.
 */
export function useCreateTask(
    projectId: number,
    defaultColumnId: number | null,
    open: boolean,
): UseCreateTaskReturn {
    const initialValues = useMemo(
        () => defaultTaskFormValues(defaultColumnId),
        [defaultColumnId],
    );

    const [values, setValues] = useState<TaskFormValues>(initialValues);
    const [errors, setErrors] = useState<
        Partial<Record<keyof TaskFormValues, string>>
    >({});
    const [processing, setProcessing] = useState(false);

    // Reset the form whenever the sheet (re)opens or targets another column.
    useEffect(() => {
        setValues(initialValues);
        setErrors({});
    }, [initialValues, open]);

    const setValue = useCallback(
        <K extends keyof TaskFormValues>(
            key: K,
            value: TaskFormValues[K],
        ): void => {
            setValues((current) => ({ ...current, [key]: value }));
        },
        [],
    );

    const canSubmit =
        values.title.trim() !== '' && values.board_column_id !== NONE_VALUE;

    const submitCreate = useCallback(
        (onCreated?: () => void): void => {
            setProcessing(true);
            setErrors({});

            router.post(
                BoardController.store.url({ project: projectId }),
                formValuesToPayload(values),
                {
                    preserveScroll: true,
                    onSuccess: () => onCreated?.(),
                    onError: (formErrors) =>
                        setErrors(
                            formErrors as Partial<
                                Record<keyof TaskFormValues, string>
                            >,
                        ),
                    onFinish: () => setProcessing(false),
                },
            );
        },
        [values, projectId],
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
