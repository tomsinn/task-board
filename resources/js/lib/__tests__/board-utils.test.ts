import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    DEFAULT_BOARD_FILTERS,
    columnColorDotClass,
    filterBoardColumns,
    formatCommentTimestamp,
    getWipStatus,
    hasActiveBoardFilters,
    isTaskOverdue,
    moveTaskOptimistically,
    reorderColumnsOptimistically,
    taskPriorityBadge,
    taskTypeBadge,
    wipBadgeClass,
} from '@/lib/board-utils';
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

afterEach(() => {
    vi.useRealTimers();
});

describe('hasActiveBoardFilters', () => {
    it('reports no active filters for defaults', () => {
        expect(hasActiveBoardFilters(DEFAULT_BOARD_FILTERS)).toBe(false);
    });

    it('ignores whitespace-only search input', () => {
        expect(
            hasActiveBoardFilters({ ...DEFAULT_BOARD_FILTERS, search: '  ' }),
        ).toBe(false);
    });

    it('detects each deviating filter', () => {
        expect(
            hasActiveBoardFilters({ ...DEFAULT_BOARD_FILTERS, search: 'bug' }),
        ).toBe(true);
        expect(
            hasActiveBoardFilters({
                ...DEFAULT_BOARD_FILTERS,
                myIssuesOnly: true,
            }),
        ).toBe(true);
        expect(
            hasActiveBoardFilters({
                ...DEFAULT_BOARD_FILTERS,
                assigneeId: '7',
            }),
        ).toBe(true);
        expect(
            hasActiveBoardFilters({ ...DEFAULT_BOARD_FILTERS, type: 'bug' }),
        ).toBe(true);
        expect(
            hasActiveBoardFilters({ ...DEFAULT_BOARD_FILTERS, epicId: 'none' }),
        ).toBe(true);
    });
});

describe('filterBoardColumns', () => {
    const searchTask = makeTask({
        id: 1,
        key: 'TSK-1',
        title: 'Fix login bug',
        type: 'bug',
        assignee_id: 7,
        epic_id: 3,
    });
    const otherTask = makeTask({ id: 2, key: 'TSK-2', title: 'Write docs' });
    const column = makeColumn({ tasks: [searchTask, otherTask] });

    it('matches search against keys and titles case-insensitively', () => {
        const filtered = filterBoardColumns(
            [column],
            { ...DEFAULT_BOARD_FILTERS, search: 'LOGIN' },
            null,
        );

        expect(filtered[0]?.tasks.map((task) => task.id)).toEqual([1]);
    });

    it('matches search against task keys', () => {
        const filtered = filterBoardColumns(
            [column],
            { ...DEFAULT_BOARD_FILTERS, search: 'tsk-2' },
            null,
        );

        expect(filtered[0]?.tasks.map((task) => task.id)).toEqual([2]);
    });

    it('filters by my issues when a current user is set', () => {
        const filtered = filterBoardColumns(
            [column],
            { ...DEFAULT_BOARD_FILTERS, myIssuesOnly: true },
            7,
        );

        expect(filtered[0]?.tasks.map((task) => task.id)).toEqual([1]);
    });

    it('keeps all tasks for my issues when no user is known', () => {
        const filtered = filterBoardColumns(
            [column],
            { ...DEFAULT_BOARD_FILTERS, myIssuesOnly: true },
            null,
        );

        expect(filtered[0]?.tasks).toHaveLength(2);
    });

    it('filters unassigned and specific assignees', () => {
        expect(
            filterBoardColumns(
                [column],
                { ...DEFAULT_BOARD_FILTERS, assigneeId: 'unassigned' },
                null,
            )[0]?.tasks.map((task) => task.id),
        ).toEqual([2]);

        expect(
            filterBoardColumns(
                [column],
                { ...DEFAULT_BOARD_FILTERS, assigneeId: '7' },
                null,
            )[0]?.tasks.map((task) => task.id),
        ).toEqual([1]);
    });

    it('filters by task type', () => {
        const filtered = filterBoardColumns(
            [column],
            { ...DEFAULT_BOARD_FILTERS, type: 'bug' },
            null,
        );

        expect(filtered[0]?.tasks.map((task) => task.id)).toEqual([1]);
    });

    it('filters by epic, including the none sentinel', () => {
        expect(
            filterBoardColumns(
                [column],
                { ...DEFAULT_BOARD_FILTERS, epicId: '3' },
                null,
            )[0]?.tasks.map((task) => task.id),
        ).toEqual([1]);

        expect(
            filterBoardColumns(
                [column],
                { ...DEFAULT_BOARD_FILTERS, epicId: 'none' },
                null,
            )[0]?.tasks.map((task) => task.id),
        ).toEqual([2]);
    });

    it('preserves column metadata and never mutates the source', () => {
        const filtered = filterBoardColumns(
            [column],
            { ...DEFAULT_BOARD_FILTERS, search: 'zzz' },
            null,
        );

        expect(filtered[0]?.name).toBe('To Do');
        expect(filtered[0]?.tasks).toEqual([]);
        expect(column.tasks).toHaveLength(2);
    });
});

describe('moveTaskOptimistically', () => {
    const todo = makeColumn({
        id: 1,
        tasks: [
            makeTask({ id: 1, position: 0 }),
            makeTask({ id: 2, position: 1 }),
            makeTask({ id: 3, position: 2 }),
        ],
    });
    const doing = makeColumn({
        id: 2,
        name: 'Doing',
        tasks: [makeTask({ id: 4 })],
    });

    it('moves a task across columns and updates its column id', () => {
        const moved = moveTaskOptimistically([todo, doing], 3, 2, 0);

        expect(moved[0]?.tasks.map((task) => task.id)).toEqual([1, 2]);
        expect(moved[1]?.tasks.map((task) => task.id)).toEqual([3, 4]);
        expect(moved[1]?.tasks[0]?.board_column_id).toBe(2);
    });

    it('reorders a task within the same column', () => {
        const moved = moveTaskOptimistically([todo, doing], 1, 1, 2);

        expect(moved[0]?.tasks.map((task) => task.id)).toEqual([2, 3, 1]);
    });

    it('clamps out-of-range target indexes', () => {
        const appended = moveTaskOptimistically([todo, doing], 1, 1, 99);
        const prepended = moveTaskOptimistically([todo, doing], 3, 1, -5);

        expect(appended[0]?.tasks.map((task) => task.id)).toEqual([2, 3, 1]);
        expect(prepended[0]?.tasks.map((task) => task.id)).toEqual([3, 1, 2]);
    });

    it('returns the same array for an unknown task id', () => {
        const columns = [todo, doing];

        expect(moveTaskOptimistically(columns, 99, 2, 0)).toBe(columns);
    });
});

describe('reorderColumnsOptimistically', () => {
    const columns = [
        makeColumn({ id: 1 }),
        makeColumn({ id: 2 }),
        makeColumn({ id: 3 }),
    ];

    it('moves a column onto another', () => {
        expect(
            reorderColumnsOptimistically(columns, 1, 3).map(
                (column) => column.id,
            ),
        ).toEqual([2, 3, 1]);

        expect(
            reorderColumnsOptimistically(columns, 3, 1).map(
                (column) => column.id,
            ),
        ).toEqual([3, 1, 2]);
    });

    it('returns the same array when dropping onto itself', () => {
        expect(reorderColumnsOptimistically(columns, 2, 2)).toBe(columns);
    });

    it('returns the same array for unknown column ids', () => {
        expect(reorderColumnsOptimistically(columns, 99, 1)).toBe(columns);
        expect(reorderColumnsOptimistically(columns, 1, 99)).toBe(columns);
    });
});

describe('getWipStatus', () => {
    it('is always normal without a positive limit', () => {
        expect(getWipStatus(10, null)).toBe('normal');
        expect(getWipStatus(10, 0)).toBe('normal');
        expect(getWipStatus(10, -1)).toBe('normal');
    });

    it('warns exactly at the limit and exceeds beyond it', () => {
        expect(getWipStatus(4, 5)).toBe('normal');
        expect(getWipStatus(5, 5)).toBe('warning');
        expect(getWipStatus(6, 5)).toBe('exceeded');
    });
});

describe('isTaskOverdue', () => {
    it('flags due dates before today', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-11T12:00:00Z'));

        expect(isTaskOverdue('2026-12-10', false)).toBe(true);
        expect(isTaskOverdue('2026-12-10T23:59:59Z', false)).toBe(true);
    });

    it('does not flag today or future due dates', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-11T12:00:00Z'));

        expect(isTaskOverdue('2026-12-11', false)).toBe(false);
        expect(isTaskOverdue('2026-12-12', false)).toBe(false);
    });

    it('ignores missing due dates and completed tasks', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-11T12:00:00Z'));

        expect(isTaskOverdue(null, false)).toBe(false);
        expect(isTaskOverdue('2026-12-10', true)).toBe(false);
    });
});

describe('formatCommentTimestamp', () => {
    const now = Date.parse('2026-12-11T12:00:00Z');

    const isoFrom = (millisecondsAgo: number): string =>
        new Date(now - millisecondsAgo).toISOString();

    it('returns empty strings for null or invalid input', () => {
        expect(formatCommentTimestamp(null)).toBe('');
        expect(formatCommentTimestamp('not-a-date')).toBe('');
    });

    it('labels recent comments as just now', () => {
        vi.useFakeTimers();
        vi.setSystemTime(now);

        expect(formatCommentTimestamp(isoFrom(30_000))).toBe('just now');
    });

    it('labels minute, hour, and day buckets', () => {
        vi.useFakeTimers();
        vi.setSystemTime(now);

        expect(formatCommentTimestamp(isoFrom(5 * 60_000))).toBe('5m ago');
        expect(formatCommentTimestamp(isoFrom(59 * 60_000))).toBe('59m ago');
        expect(formatCommentTimestamp(isoFrom(60 * 60_000))).toBe('1h ago');
        expect(formatCommentTimestamp(isoFrom(23 * 3_600_000))).toBe('23h ago');
        expect(formatCommentTimestamp(isoFrom(24 * 3_600_000))).toBe('1d ago');
        expect(formatCommentTimestamp(isoFrom(6 * 86_400_000))).toBe('6d ago');
    });

    it('falls back to a locale date after a week', () => {
        vi.useFakeTimers();
        vi.setSystemTime(now);

        expect(formatCommentTimestamp(isoFrom(8 * 86_400_000))).toBe(
            'Dec 3, 2026',
        );
    });
});

describe('badges and classes', () => {
    it('resolves task type badges', () => {
        expect(taskTypeBadge('story').label).toBe('Story');
        expect(taskTypeBadge('task').label).toBe('Task');
        expect(taskTypeBadge('bug').label).toBe('Bug');
        expect(taskTypeBadge('subtask').label).toBe('Subtask');
        expect(typeof taskTypeBadge('bug').icon).not.toBe('undefined');
    });

    it('resolves task priority badges', () => {
        expect(taskPriorityBadge('low').label).toBe('Low');
        expect(taskPriorityBadge('medium').label).toBe('Medium');
        expect(taskPriorityBadge('high').label).toBe('High');
    });

    it('maps every column color to a dot class', () => {
        expect(columnColorDotClass).toEqual({
            gray: 'bg-gray-400',
            info: 'bg-blue-500',
            warning: 'bg-amber-500',
            success: 'bg-emerald-500',
        });
    });

    it('maps WIP statuses to badge classes', () => {
        expect(wipBadgeClass('normal')).toContain('bg-muted');
        expect(wipBadgeClass('warning')).toContain('amber');
        expect(wipBadgeClass('exceeded')).toContain('red');
    });
});
