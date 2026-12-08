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
    BoardFilters,
    BoardTask,
    TaskPriority,
    TaskType,
} from '@/types/board';

export const DEFAULT_BOARD_FILTERS: BoardFilters = {
    search: '',
    myIssuesOnly: false,
    assigneeId: 'all',
    type: 'all',
    epicId: 'all',
};

/**
 * Whether any board quick filter currently deviates from its default.
 */
export function hasActiveBoardFilters(filters: BoardFilters): boolean {
    return (
        filters.search.trim() !== '' ||
        filters.myIssuesOnly ||
        filters.assigneeId !== 'all' ||
        filters.type !== 'all' ||
        filters.epicId !== 'all'
    );
}

/**
 * Match a single task against the active board filters.
 */
function taskMatchesFilters(
    task: BoardTask,
    filters: BoardFilters,
    currentUserId: number | null,
): boolean {
    const search = filters.search.trim().toLowerCase();

    if (
        search !== '' &&
        !task.key.toLowerCase().includes(search) &&
        !task.title.toLowerCase().includes(search)
    ) {
        return false;
    }

    if (
        filters.myIssuesOnly &&
        currentUserId !== null &&
        task.assignee_id !== currentUserId
    ) {
        return false;
    }

    if (filters.assigneeId === 'unassigned') {
        if (task.assignee_id !== null) {
            return false;
        }
    } else if (filters.assigneeId !== 'all') {
        if (task.assignee_id !== Number(filters.assigneeId)) {
            return false;
        }
    }

    if (filters.type !== 'all' && task.type !== filters.type) {
        return false;
    }

    if (filters.epicId === 'none') {
        if (task.epic_id !== null) {
            return false;
        }
    } else if (filters.epicId !== 'all') {
        if (task.epic_id !== Number(filters.epicId)) {
            return false;
        }
    }

    return true;
}

/**
 * Return columns whose tasks match the active board filters.
 */
export function filterBoardColumns(
    columns: BoardColumnItem[],
    filters: BoardFilters,
    currentUserId: number | null,
): BoardColumnItem[] {
    return columns.map((column) => ({
        ...column,
        tasks: column.tasks.filter((task) =>
            taskMatchesFilters(task, filters, currentUserId),
        ),
    }));
}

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
 * Format a comment timestamp as a short relative label ("just now",
 * "5m ago", "2h ago", "3d ago") falling back to a locale date after a week.
 */
export function formatCommentTimestamp(iso: string | null): string {
    if (iso === null) {
        return '';
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const minutes = Math.floor((Date.now() - date.getTime()) / 60_000);

    if (minutes < 1) {
        return 'just now';
    }

    if (minutes < 60) {
        return `${minutes}m ago`;
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        return `${hours}h ago`;
    }

    const days = Math.floor(hours / 24);

    if (days < 7) {
        return `${days}d ago`;
    }

    return date.toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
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
