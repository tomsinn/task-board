import type { BoardTaskActivity, TaskActivityChange } from '@/types/board';

/**
 * Fallback labels for null values per tracked field, so sentences stay
 * readable when a value is removed (unassigned, no epic, backlog, …).
 */
const NULL_LABELS: Record<string, string> = {
    assignee_id: 'Unassigned',
    sprint_id: 'the backlog',
    epic_id: 'None',
    board_column_id: 'None',
    due_date: 'None',
    title: 'None',
};

function nullLabel(field: string): string {
    return NULL_LABELS[field] ?? 'None';
}

function label(value: string | null, field: string): string {
    return value !== null ? value : nullLabel(field);
}

/**
 * Format a single tracked field change into a concise sentence fragment
 * (without the leading actor name).
 */
function describeChange(change: TaskActivityChange): string {
    const from = label(change.from, change.field);
    const to = label(change.to, change.field);

    return matchField(change.field, from, to);
}

function matchField(field: string, from: string, to: string): string {
    switch (field) {
        case 'title':
            return `renamed the task from "${from}" to "${to}"`;
        case 'priority':
            return `changed priority from ${from} to ${to}`;
        case 'type':
            return `changed type from ${from} to ${to}`;
        case 'due_date':
            return `changed the due date from ${from} to ${to}`;
        case 'board_column_id':
            return `moved from ${from} to ${to}`;
        case 'sprint_id':
            return `moved sprint from ${from} to ${to}`;
        case 'assignee_id':
            return `reassigned from ${from} to ${to}`;
        case 'epic_id':
            return `changed epic from ${from} to ${to}`;
        default:
            return `changed ${field} from ${from} to ${to}`;
    }
}

/**
 * Format a task activity entry into a concise human-readable description
 * such as "created the task", "moved from To Do to In Progress", or
 * "changed priority from Low to High".
 */
export function formatActivityDescription(activity: BoardTaskActivity): string {
    if (activity.action === 'created') {
        return 'created the task';
    }

    const changes = activity.changes ?? [];

    if (activity.action === 'column_moved') {
        const move = changes.find(
            (change) => change.field === 'board_column_id',
        );

        if (move !== undefined) {
            return describeChange(move);
        }

        return 'moved the task to another column';
    }

    if (changes.length === 0) {
        return 'updated the task';
    }

    return changes.map(describeChange).join(', ');
}
