import type { BoardColumnItem, BoardTask } from '@/types/board';

/**
 * Format a sprint's start/end dates as a short human-readable range,
 * falling back to whichever bound is set or a placeholder when unset.
 */
export function formatSprintDateRange(
    startsAt: string | null,
    endsAt: string | null,
): string {
    const formatDate = (date: string): string =>
        new Date(`${date.slice(0, 10)}T00:00:00`).toLocaleDateString(
            undefined,
            { month: 'short', day: 'numeric' },
        );

    if (startsAt !== null && endsAt !== null) {
        return `${formatDate(startsAt)} – ${formatDate(endsAt)}`;
    }

    if (startsAt !== null) {
        return `Starts ${formatDate(startsAt)}`;
    }

    if (endsAt !== null) {
        return `Ends ${formatDate(endsAt)}`;
    }

    return 'No dates set';
}

export type SprintTaskCounts = {
    total: number;
    completed: number;
    incomplete: number;
};

/**
 * Count a sprint's tasks as completed vs. incomplete based on whether the
 * task sits in a completed board column.
 */
export function countSprintTasks(
    tasks: BoardTask[],
    columns: BoardColumnItem[],
): SprintTaskCounts {
    const completedColumnIds = new Set(
        columns
            .filter((column) => column.is_completed)
            .map((column) => column.id),
    );

    const completed = tasks.filter(
        (task) =>
            task.board_column_id !== null &&
            completedColumnIds.has(task.board_column_id),
    ).length;

    return {
        total: tasks.length,
        completed,
        incomplete: tasks.length - completed,
    };
}

/**
 * Return columns reduced to the tasks assigned to the given sprint.
 */
export function filterColumnsBySprint(
    columns: BoardColumnItem[],
    sprintId: number,
): BoardColumnItem[] {
    return columns.map((column) => ({
        ...column,
        tasks: column.tasks.filter((task) => task.sprint_id === sprintId),
    }));
}
