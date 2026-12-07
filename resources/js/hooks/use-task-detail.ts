import { router } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import BoardController from '@/actions/App/Http/Controllers/BoardController';
import { formValuesToPayload, taskToFormValues } from '@/lib/task-form';
import type { BoardTask, TaskFormValues } from '@/types/board';

export type UseTaskDetailReturn = {
    values: TaskFormValues;
    errors: Partial<Record<keyof TaskFormValues, string>>;
    processing: boolean;
    isDirty: boolean;
    setValue: <K extends keyof TaskFormValues>(
        key: K,
        value: TaskFormValues[K],
    ) => void;
    submitUpdate: (onSaved?: () => void) => void;
    deleteTask: (onDeleted?: () => void) => void;
};

/**
 * Owns the editable form state for the task detail drawer: value
 * initialization from the selected task, dirty tracking against the last
 * server state, validation errors, and the Inertia mutations.
 */
export function useTaskDetail(
    task: BoardTask,
    projectId: number,
): UseTaskDetailReturn {
    const initialValues = useMemo(() => taskToFormValues(task), [task]);

    const [values, setValues] = useState<TaskFormValues>(initialValues);
    const [errors, setErrors] = useState<
        Partial<Record<keyof TaskFormValues, string>>
    >({});
    const [processing, setProcessing] = useState(false);

    // Re-sync the form whenever a different task is selected or the server
    // pushes fresh props after a successful mutation.
    useEffect(() => {
        setValues(initialValues);
        setErrors({});
    }, [initialValues]);

    const setValue = useCallback(
        <K extends keyof TaskFormValues>(
            key: K,
            value: TaskFormValues[K],
        ): void => {
            setValues((current) => ({ ...current, [key]: value }));
        },
        [],
    );

    const isDirty = useMemo(
        () => JSON.stringify(values) !== JSON.stringify(initialValues),
        [initialValues, values],
    );

    const submitUpdate = useCallback(
        (onSaved?: () => void): void => {
            setProcessing(true);
            setErrors({});

            router.patch(
                BoardController.update.url({
                    project: projectId,
                    task: task.id,
                }),
                formValuesToPayload(values),
                {
                    preserveScroll: true,
                    onSuccess: () => onSaved?.(),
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
        [task.id, values, projectId],
    );

    const deleteTask = useCallback(
        (onDeleted?: () => void): void => {
            setProcessing(true);

            router.delete(
                BoardController.destroy.url({
                    project: projectId,
                    task: task.id,
                }),
                {
                    preserveScroll: true,
                    onSuccess: () => onDeleted?.(),
                    onFinish: () => setProcessing(false),
                },
            );
        },
        [task.id, projectId],
    );

    return {
        values,
        errors,
        processing,
        isDirty,
        setValue,
        submitUpdate,
        deleteTask,
    };
}
