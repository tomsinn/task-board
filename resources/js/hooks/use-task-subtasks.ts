import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import TaskSubtaskController from '@/actions/App/Http/Controllers/TaskSubtaskController';
import type { BoardTask } from '@/types/board';

export type UseTaskSubtasksReturn = {
    title: string;
    errors: Partial<Record<'title', string>>;
    processing: boolean;
    togglingId: number | null;
    deletingId: number | null;
    setTitle: (value: string) => void;
    addSubtask: () => void;
    toggleSubtask: (subtaskId: number) => void;
    deleteSubtask: (subtaskId: number) => void;
};

/**
 * Owns the subtask checklist state for the task detail drawer: the draft
 * title, validation errors, and the Inertia mutations for adding, toggling,
 * and deleting subtasks. Resets the draft when a different task is selected.
 */
export function useTaskSubtasks(
    task: BoardTask,
    projectId: number,
): UseTaskSubtasksReturn {
    const [title, setTitle] = useState('');
    const [errors, setErrors] = useState<Partial<Record<'title', string>>>({});
    const [processing, setProcessing] = useState(false);
    const [togglingId, setTogglingId] = useState<number | null>(null);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    // Clear the draft whenever the drawer switches to another task.
    useEffect(() => {
        setTitle('');
        setErrors({});
    }, [task.id]);

    const addSubtask = useCallback((): void => {
        setProcessing(true);
        setErrors({});

        router.post(
            TaskSubtaskController.store.url({
                project: projectId,
                task: task.id,
            }),
            { title: title.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setTitle(''),
                onError: (formErrors) =>
                    setErrors(formErrors as Partial<Record<'title', string>>),
                onFinish: () => setProcessing(false),
            },
        );
    }, [title, task.id, projectId]);

    const toggleSubtask = useCallback(
        (subtaskId: number): void => {
            setTogglingId(subtaskId);

            router.patch(
                TaskSubtaskController.toggle.url({
                    project: projectId,
                    task: task.id,
                    subtask: subtaskId,
                }),
                {},
                {
                    preserveScroll: true,
                    onFinish: () => setTogglingId(null),
                },
            );
        },
        [task.id, projectId],
    );

    const deleteSubtask = useCallback(
        (subtaskId: number): void => {
            setDeletingId(subtaskId);

            router.delete(
                TaskSubtaskController.destroy.url({
                    project: projectId,
                    task: task.id,
                    subtask: subtaskId,
                }),
                {
                    preserveScroll: true,
                    onFinish: () => setDeletingId(null),
                },
            );
        },
        [task.id, projectId],
    );

    return {
        title,
        errors,
        processing,
        togglingId,
        deletingId,
        setTitle,
        addSubtask,
        toggleSubtask,
        deleteSubtask,
    };
}
