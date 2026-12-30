import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    combineDateAndOptionalTimeToIso,
    computeElapsedSeconds,
    currentWeekStart,
    extractLocalDateAndTime,
    formatDayLabel,
    formatDurationClock,
    formatDurationHuman,
    formatTimeOfDay,
    formatWeekRange,
    formatWeekdayLabel,
    groupEntriesByDate,
    parseDurationInput,
    shiftWeekStart,
} from '@/lib/time-tracking';
import type { TimeEntry } from '@/types/time-tracking';

function makeTimeEntry(overrides: Partial<TimeEntry> = {}): TimeEntry {
    return {
        id: 1,
        description: null,
        started_at: '2026-12-08T09:00:00Z',
        ended_at: '2026-12-08T10:00:00Z',
        duration_seconds: 3600,
        is_billable: true,
        is_running: false,
        project: { id: 1, name: 'Apollo', key: 'APP' },
        task: null,
        user: { id: 1, name: 'Tom' },
        ...overrides,
    };
}

afterEach(() => {
    vi.useRealTimers();
});

describe('formatDurationClock', () => {
    it('formats zero seconds', () => {
        expect(formatDurationClock(0)).toBe('00:00:00');
    });

    it('pads hours, minutes, and seconds', () => {
        expect(formatDurationClock(5431)).toBe('01:30:31');
        expect(formatDurationClock(65)).toBe('00:01:05');
    });

    it('floors fractional seconds', () => {
        expect(formatDurationClock(3661.9)).toBe('01:01:01');
    });

    it('clamps negative durations to zero', () => {
        expect(formatDurationClock(-10)).toBe('00:00:00');
    });
});

describe('formatDurationHuman', () => {
    it('formats zero as 0m', () => {
        expect(formatDurationHuman(0)).toBe('0m');
    });

    it('formats sub-minute durations in seconds', () => {
        expect(formatDurationHuman(30)).toBe('30s');
    });

    it('formats minute-only durations', () => {
        expect(formatDurationHuman(3599)).toBe('59m');
    });

    it('formats combined hours and minutes', () => {
        expect(formatDurationHuman(5400)).toBe('1h 30m');
    });

    it('omits minutes when they are zero', () => {
        expect(formatDurationHuman(3600)).toBe('1h');
        expect(formatDurationHuman(7200)).toBe('2h');
    });

    it('rounds fractional seconds before formatting', () => {
        expect(formatDurationHuman(59.6)).toBe('1m');
    });

    it('clamps negative durations to zero', () => {
        expect(formatDurationHuman(-5)).toBe('0m');
    });
});

describe('computeElapsedSeconds', () => {
    it('computes whole elapsed seconds from an ISO start time', () => {
        const startedAt = '2026-12-11T09:00:00Z';
        const nowMs = Date.parse('2026-12-11T09:02:03.750Z');

        expect(computeElapsedSeconds(startedAt, nowMs)).toBe(123);
    });

    it('returns zero for a start time in the future', () => {
        const startedAt = '2026-12-11T09:00:00Z';
        const nowMs = Date.parse('2026-12-11T08:00:00Z');

        expect(computeElapsedSeconds(startedAt, nowMs)).toBe(0);
    });

    it('returns zero for an invalid start timestamp', () => {
        expect(
            computeElapsedSeconds(
                'not-a-date',
                Date.parse('2026-12-11T09:00:00Z'),
            ),
        ).toBe(0);
    });
});

describe('parseDurationInput', () => {
    it('parses clock notation', () => {
        expect(parseDurationInput('1:30')).toBe(5400);
        expect(parseDurationInput('01:30:45')).toBe(5445);
        expect(parseDurationInput('90:00')).toBe(324000);
    });

    it('parses decimal hours', () => {
        expect(parseDurationInput('1.5')).toBe(5400);
        expect(parseDurationInput('0.5')).toBe(1800);
    });

    it('parses unit tokens', () => {
        expect(parseDurationInput('1h 30m')).toBe(5400);
        expect(parseDurationInput('1h30m')).toBe(5400);
        expect(parseDurationInput('90m')).toBe(5400);
        expect(parseDurationInput('45s')).toBe(45);
        expect(parseDurationInput('2h 15m 30s')).toBe(8130);
        expect(parseDurationInput('1.5h')).toBe(5400);
    });

    it('is case-insensitive and trims whitespace', () => {
        expect(parseDurationInput('  1H 30M  ')).toBe(5400);
    });

    it('rejects clock notation with out-of-range units', () => {
        expect(parseDurationInput('1:60')).toBeNull();
        expect(parseDurationInput('0:00:60')).toBeNull();
    });

    it('returns null for empty or uninterpretable input', () => {
        expect(parseDurationInput('')).toBeNull();
        expect(parseDurationInput('   ')).toBeNull();
        expect(parseDurationInput('abc')).toBeNull();
        expect(parseDurationInput('1h abc')).toBeNull();
    });
});

describe('groupEntriesByDate', () => {
    it('returns an empty array for no entries', () => {
        expect(groupEntriesByDate([])).toEqual([]);
    });

    it('groups entries per calendar day preserving order and summing seconds', () => {
        const morning = makeTimeEntry({ id: 1, duration_seconds: 3600 });
        const afternoon = makeTimeEntry({
            id: 2,
            started_at: '2026-12-08T14:00:00Z',
            duration_seconds: 900,
        });
        const nextDay = makeTimeEntry({
            id: 3,
            started_at: '2026-12-09T09:00:00Z',
            duration_seconds: 1800,
        });

        expect(groupEntriesByDate([morning, nextDay, afternoon])).toEqual([
            {
                date: '2026-12-08',
                entries: [morning, afternoon],
                total_seconds: 4500,
            },
            {
                date: '2026-12-09',
                entries: [nextDay],
                total_seconds: 1800,
            },
        ]);
    });
});

describe('shiftWeekStart', () => {
    it('shifts forward by whole weeks', () => {
        expect(shiftWeekStart('2026-12-07', 7)).toBe('2026-12-14');
    });

    it('shifts backward across month boundaries', () => {
        expect(shiftWeekStart('2026-12-07', -7)).toBe('2026-11-30');
        expect(shiftWeekStart('2027-01-01', -1)).toBe('2026-12-31');
    });

    it('returns the same date for a zero shift', () => {
        expect(shiftWeekStart('2026-12-07', 0)).toBe('2026-12-07');
    });
});

describe('currentWeekStart', () => {
    it('returns the Monday of the current week mid-week', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-10T12:00:00Z')); // Thursday

        expect(currentWeekStart()).toBe('2026-12-07');
    });

    it('rolls Sunday back to the previous Monday', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-13T12:00:00Z')); // Sunday

        expect(currentWeekStart()).toBe('2026-12-07');
    });

    it('returns the same day on Monday', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-07T00:00:00Z')); // Monday

        expect(currentWeekStart()).toBe('2026-12-07');
    });
});

describe('formatWeekRange', () => {
    it('formats a week range with an en dash', () => {
        expect(formatWeekRange('2026-12-07', '2026-12-13')).toBe(
            'Dec 7 – Dec 13, 2026',
        );
    });
});

describe('formatDayLabel', () => {
    it('formats a date key as a short day label', () => {
        expect(formatDayLabel('2026-12-08')).toBe('Tue, Dec 8');
    });
});

describe('formatWeekdayLabel', () => {
    it('formats a date key as a short weekday', () => {
        expect(formatWeekdayLabel('2026-12-07')).toBe('Mon');
    });
});

describe('formatTimeOfDay', () => {
    it('formats an ISO timestamp as a local 12-hour clock time', () => {
        expect(formatTimeOfDay('2026-12-11T14:30:00Z')).toBe('2:30 PM');
    });

    it('returns an empty string for invalid timestamps', () => {
        expect(formatTimeOfDay('not-a-date')).toBe('');
    });
});

describe('extractLocalDateAndTime', () => {
    it('splits a valid ISO timestamp into local date and 24-hour time', () => {
        expect(extractLocalDateAndTime('2026-12-11T14:30:45Z')).toEqual({
            date: '2026-12-11',
            time: '14:30',
        });
    });

    it('defaults to today when no timestamp is given', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-11T08:05:00Z'));

        expect(extractLocalDateAndTime(null)).toEqual({
            date: '2026-12-11',
            time: '08:05',
        });
    });

    it('falls back to today with an empty time for invalid input', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-11T08:05:00Z'));

        expect(extractLocalDateAndTime('not-a-date')).toEqual({
            date: '2026-12-11',
            time: '',
        });
    });
});

describe('combineDateAndOptionalTimeToIso', () => {
    it('combines a date and time into an ISO timestamp', () => {
        expect(combineDateAndOptionalTimeToIso('2026-12-11', '14:30')).toBe(
            '2026-12-11T14:30:00.000Z',
        );
    });

    it('pads single-digit hours', () => {
        expect(combineDateAndOptionalTimeToIso('2026-12-11', '9:05')).toBe(
            '2026-12-11T09:05:00.000Z',
        );
    });

    it('defaults a blank time to 09:00 local', () => {
        expect(combineDateAndOptionalTimeToIso('2026-12-11')).toBe(
            '2026-12-11T09:00:00.000Z',
        );
        expect(combineDateAndOptionalTimeToIso('2026-12-11', '  ')).toBe(
            '2026-12-11T09:00:00.000Z',
        );
    });
});
