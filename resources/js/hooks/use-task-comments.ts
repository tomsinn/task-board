import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import TaskCommentController from '@/actions/App/Http/Controllers/TaskCommentController';
import type { BoardTask } from '@/types/board';

export type UseTaskCommentsReturn = {
    body: string;
    errors: Partial<Record<'body', string>>;
    processing: boolean;
    deletingId: number | null;
    setBody: (value: string) => void;
    submitComment: () => void;
    deleteComment: (commentId: number) => void;
};

/**
 * Owns the comment composer state for the task detail drawer: the draft
 * body, validation errors, and the Inertia mutations for posting and
 * deleting comments. Resets the draft when a different task is selected.
 */
export function useTaskComments(
    task: BoardTask,
    projectId: number,
): UseTaskCommentsReturn {
    const [body, setBody] = useState('');
    const [errors, setErrors] = useState<Partial<Record<'body', string>>>({});
    const [processing, setProcessing] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    // Clear the draft whenever the drawer switches to another task.
    useEffect(() => {
        setBody('');
        setErrors({});
    }, [task.id]);

    const submitComment = useCallback((): void => {
        setProcessing(true);
        setErrors({});

        router.post(
            TaskCommentController.store.url({
                project: projectId,
                task: task.id,
            }),
            { body: body.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setBody(''),
                onError: (formErrors) =>
                    setErrors(formErrors as Partial<Record<'body', string>>),
                onFinish: () => setProcessing(false),
            },
        );
    }, [body, task.id, projectId]);

    const deleteComment = useCallback(
        (commentId: number): void => {
            setDeletingId(commentId);

            router.delete(
                TaskCommentController.destroy.url({
                    project: projectId,
                    task: task.id,
                    comment: commentId,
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
        body,
        errors,
        processing,
        deletingId,
        setBody,
        submitComment,
        deleteComment,
    };
}
