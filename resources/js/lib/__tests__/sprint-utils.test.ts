import { describe, expect, it } from 'vite-plus/test';
import {
    countSprintTasks,
    filterColumnsBySprint,
    formatSprintDateRange,
} from '@/lib/sprint-utils';
import type { BoardColumnItem, BoardTask } from '@/types/board';

function makeTask(overrides: Partial<BoardTask> = {}): BoardTask {
    return {
        id: 1,
        project_id: 1,
        key: 'TSK-1',
        title: 'Task',
        description: null,
        type: 'task',
        priority: 'medium',
        due_date: null,
        position: 0,
        board_column_id: 1,
        sprint_id: null,
        epic_id: null,
        assignee_id: null,
        comments: [],
        subtasks: [],
        activities: [],
        reporter: null,
        epic: null,
        team: null,
        assignee: null,
        ...overrides,
    };
}

function makeColumn(overrides: Partial<BoardColumnItem> = {}): BoardColumnItem {
    return {
        id: 1,
        name: 'To Do',
        color: 'gray',
        position: 0,
        wip_limit: null,
        is_completed: false,
        tasks: [],
        ...overrides,
    };
}

describe('formatSprintDateRange', () => {
    it('formats a full start/end range', () => {
        expect(formatSprintDateRange('2026-12-07', '2026-12-14')).toBe(
            'Dec 7 – Dec 14',
        );
    });

    it('falls back to a start-only label', () => {
        expect(formatSprintDateRange('2026-12-07', null)).toBe('Starts Dec 7');
    });

    it('falls back to an end-only label', () => {
        expect(formatSprintDateRange(null, '2026-12-14')).toBe('Ends Dec 14');
    });

    it('uses a placeholder when both bounds are unset', () => {
        expect(formatSprintDateRange(null, null)).toBe('No dates set');
    });

    it('ignores any time component on the date bounds', () => {
        expect(formatSprintDateRange('2026-12-07T08:00:00Z', null)).toBe(
            'Starts Dec 7',
        );
    });
});

describe('countSprintTasks', () => {
    const columns = [
        makeColumn({ id: 1, name: 'To Do' }),
        makeColumn({ id: 2, name: 'Doing', is_completed: false }),
        makeColumn({ id: 3, name: 'Done', is_completed: true }),
    ];

    it('counts everything as incomplete when no columns are completed', () => {
        const counts = countSprintTasks(
            [makeTask({ id: 1 }), makeTask({ id: 2 })],
            columns.slice(0, 2),
        );

        expect(counts).toEqual({ total: 2, completed: 0, incomplete: 2 });
    });

    it('counts tasks in completed columns as completed', () => {
        const counts = countSprintTasks(
            [
                makeTask({ id: 1, board_column_id: 1 }),
                makeTask({ id: 2, board_column_id: 3 }),
                makeTask({ id: 3, board_column_id: 2 }),
            ],
            columns,
        );

        expect(counts).toEqual({ total: 3, completed: 1, incomplete: 2 });
    });

    it('treats tasks without a column as incomplete', () => {
        const counts = countSprintTasks(
            [makeTask({ id: 1, board_column_id: null })],
            columns,
        );

        expect(counts).toEqual({ total: 1, completed: 0, incomplete: 1 });
    });

    it('returns zeros for an empty task list', () => {
        expect(countSprintTasks([], columns)).toEqual({
            total: 0,
            completed: 0,
            incomplete: 0,
        });
    });
});

describe('filterColumnsBySprint', () => {
    it('keeps only the tasks assigned to the given sprint', () => {
        const columns = [
            makeColumn({
                id: 1,
                tasks: [
                    makeTask({ id: 1, sprint_id: 5 }),
                    makeTask({ id: 2, sprint_id: 6 }),
                    makeTask({ id: 3, sprint_id: null }),
                ],
            }),
        ];

        const filtered = filterColumnsBySprint(columns, 5);

        expect(filtered[0]?.tasks.map((task) => task.id)).toEqual([1]);
        expect(filtered[0]?.name).toBe('To Do');
        expect(columns[0]?.tasks).toHaveLength(3);
    });
});
