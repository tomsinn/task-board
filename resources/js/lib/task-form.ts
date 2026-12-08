import type { BoardColumnItem, BoardTask, TaskFormValues } from '@/types/board';

export const NONE_VALUE = 'none';
export const UNASSIGNED_VALUE = 'unassigned';

/**
 * Build empty form values for the quick-create flow, optionally
 * pre-selecting the column the user clicked "+ Add task" in.
 */
export function defaultTaskFormValues(
    defaultColumnId: number | null,
): TaskFormValues {
    return {
        title: '',
        description: '',
        type: 'task',
        priority: 'medium',
        board_column_id:
            defaultColumnId !== null ? String(defaultColumnId) : NONE_VALUE,
        epic_id: NONE_VALUE,
        assignee_id: UNASSIGNED_VALUE,
        due_date: '',
    };
}

/**
 * Convert a board task into select-safe form values for the detail drawer.
 */
export function taskToFormValues(task: BoardTask): TaskFormValues {
    return {
        title: task.title,
        description: task.description ?? '',
        type: task.type,
        priority: task.priority,
        board_column_id:
            task.board_column_id !== null
                ? String(task.board_column_id)
                : NONE_VALUE,
        epic_id: task.epic_id !== null ? String(task.epic_id) : NONE_VALUE,
        assignee_id:
            task.assignee_id !== null
                ? String(task.assignee_id)
                : UNASSIGNED_VALUE,
        due_date: task.due_date !== null ? task.due_date.slice(0, 10) : '',
    };
}

/**
 * Normalize form values back into the PATCH /board/{project}/tasks/{task} payload.
 */
export function formValuesToPayload(
    values: TaskFormValues,
): Record<string, string> {
    return {
        title: values.title.trim(),
        description:
            values.description.trim() === '' ? '' : values.description.trim(),
        type: values.type,
        priority: values.priority,
        board_column_id: values.board_column_id,
        epic_id: values.epic_id === NONE_VALUE ? '' : values.epic_id,
        assignee_id:
            values.assignee_id === UNASSIGNED_VALUE ? '' : values.assignee_id,
        due_date: values.due_date,
    };
}

/**
 * Find a task across all board columns by its ID.
 */
export function findTaskById(
    columns: BoardColumnItem[],
    taskId: number,
): BoardTask | null {
    for (const column of columns) {
        const task = column.tasks.find((task) => task.id === taskId);

        if (task !== undefined) {
            return task;
        }
    }

    return null;
}
