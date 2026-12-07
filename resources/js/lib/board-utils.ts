import {
    ArrowDown,
    BookOpen,
    Bug,
    CheckSquare,
    ChevronsUp,
    CornerDownRight,
    Equal,
    type LucideIcon,
} from 'lucide-react';
import type {
    BoardColumnColor,
    BoardColumnItem,
    TaskPriority,
    TaskType,
} from '@/types/board';

export type WipStatus = 'normal' | 'warning' | 'exceeded';

export type BoardBadge = {
    label: string;
    icon: LucideIcon;
    className: string;
};

/**
 * Move a task between columns / within a column purely in memory.
 */
export function moveTaskOptimistically(
    columns: BoardColumnItem[],
    taskId: number,
    targetColumnId: number,
    targetIndex: number,
): BoardColumnItem[] {
    const moved = columns
        .flatMap((column) => column.tasks)
        .find((task) => task.id === taskId);

    if (moved === undefined) {
        return columns;
    }

    return columns.map((column) => {
        const tasks = column.tasks.filter((task) => task.id !== taskId);

        if (column.id !== targetColumnId) {
            return { ...column, tasks };
        }

        const index = Math.max(0, Math.min(targetIndex, tasks.length));

        return {
            ...column,
            tasks: [
                ...tasks.slice(0, index),
                { ...moved, board_column_id: targetColumnId },
                ...tasks.slice(index),
            ],
        };
    });
}

/**
 * Reorder board columns by moving one column onto another.
 */
export function reorderColumnsOptimistically(
    columns: BoardColumnItem[],
    activeColumnId: number,
    overColumnId: number,
): BoardColumnItem[] {
    const fromIndex = columns.findIndex(
        (column) => column.id === activeColumnId,
    );
    const toIndex = columns.findIndex((column) => column.id === overColumnId);

    if (fromIndex === -1 || toIndex === -1 || fromIndex === toIndex) {
        return columns;
    }

    const reordered = [...columns];
    const [moved] = reordered.splice(fromIndex, 1);
    reordered.splice(toIndex, 0, moved);

    return reordered;
}

/**
 * Classify a column's task count against its WIP limit.
 */
export function getWipStatus(
    count: number,
    wipLimit: number | null,
): WipStatus {
    if (wipLimit === null || wipLimit <= 0) {
        return 'normal';
    }

    if (count > wipLimit) {
        return 'exceeded';
    }

    if (count === wipLimit) {
        return 'warning';
    }

    return 'normal';
}

/**
 * Determine whether a task's due date has passed and it is not completed.
 */
export function isTaskOverdue(
    dueDate: string | null,
    isCompleted: boolean,
): boolean {
    if (dueDate === null || isCompleted) {
        return false;
    }

    const due = new Date(`${dueDate.slice(0, 10)}T00:00:00`);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return due.getTime() < today.getTime();
}

/**
 * Resolve badge styling and icon for a task type.
 */
export function taskTypeBadge(type: TaskType): BoardBadge {
    return {
        story: { label: 'Story', icon: BookOpen, className: 'text-blue-500' },
        task: {
            label: 'Task',
            icon: CheckSquare,
            className: 'text-emerald-500',
        },
        bug: { label: 'Bug', icon: Bug, className: 'text-red-500' },
        subtask: {
            label: 'Subtask',
            icon: CornerDownRight,
            className: 'text-muted-foreground',
        },
    }[type];
}

/**
 * Resolve badge styling and icon for a task priority.
 */
export function taskPriorityBadge(priority: TaskPriority): BoardBadge {
    return {
        low: { label: 'Low', icon: ArrowDown, className: 'text-sky-500' },
        medium: { label: 'Medium', icon: Equal, className: 'text-amber-500' },
        high: {
            label: 'High',
            icon: ChevronsUp,
            className: 'text-red-500',
        },
    }[priority];
}

/**
 * Tailwind classes for the board column color dot.
 */
export const columnColorDotClass: Record<BoardColumnColor, string> = {
    gray: 'bg-gray-400',
    info: 'bg-blue-500',
    warning: 'bg-amber-500',
    success: 'bg-emerald-500',
};

/**
 * Tailwind classes for the WIP badge based on its status.
 */
export function wipBadgeClass(status: WipStatus): string {
    return {
        normal: 'bg-muted text-muted-foreground',
        warning:
            'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-400',
        exceeded:
            'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-400',
    }[status];
}
