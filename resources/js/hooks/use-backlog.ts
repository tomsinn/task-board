import SprintController from '@/actions/App/Http/Controllers/SprintController';
import { router } from '@inertiajs/react';

export type CreateSprintValues = {
    name: string;
    goal: string;
    starts_at: string;
    ends_at: string;
};

export type UseBacklogReturn = {
    createSprint: (values: CreateSprintValues, onSuccess?: () => void) => void;
    startSprint: (sprintId: number) => void;
    completeSprint: (sprintId: number, targetSprintId?: number | null) => void;
    assignTaskSprint: (taskId: number, sprintId: number | null) => void;
};

/**
 * Owns the Inertia mutations for the backlog page: creating, starting and
 * completing sprints plus moving tasks between the backlog and sprints.
 */
export function useBacklog(projectId: number): UseBacklogReturn {
    const createSprint = (
        values: CreateSprintValues,
        onSuccess?: () => void,
    ): void => {
        router.post(
            SprintController.store.url({ project: projectId }),
            {
                name: values.name.trim(),
                goal: values.goal.trim() === '' ? null : values.goal.trim(),
                starts_at: values.starts_at === '' ? null : values.starts_at,
                ends_at: values.ends_at === '' ? null : values.ends_at,
            },
            {
                preserveScroll: true,
                onSuccess: () => onSuccess?.(),
            },
        );
    };

    const startSprint = (sprintId: number): void => {
        router.patch(
            SprintController.start.url({
                project: projectId,
                sprint: sprintId,
            }),
            {},
            { preserveScroll: true },
        );
    };

    const completeSprint = (
        sprintId: number,
        targetSprintId?: number | null,
    ): void => {
        router.patch(
            SprintController.complete.url({
                project: projectId,
                sprint: sprintId,
            }),
            { target_sprint_id: targetSprintId ?? null },
            { preserveScroll: true },
        );
    };

    const assignTaskSprint = (
        taskId: number,
        sprintId: number | null,
    ): void => {
        router.patch(
            SprintController.assignTask.url({
                project: projectId,
                task: taskId,
            }),
            { sprint_id: sprintId },
            { preserveScroll: true },
        );
    };

    return { createSprint, startSprint, completeSprint, assignTaskSprint };
}
